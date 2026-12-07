<?php

namespace App\Livewire\Suppliers;

use App\Models\Account;
use App\Models\GoodsReceivedNote;
use App\Models\Supplier;
use App\Models\SupplierPaymentAllocation;
use App\Services\SupplierLedgerService;
use App\Services\AccountTransactionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class SupplierDetail extends Component
{
    public Supplier $supplier;

    public function mount(Supplier $supplier): void
    {
        $this->authorize('view suppliers');
        $this->supplier = $supplier;
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    /**
     * GRNs still owing money, with their TRUE remaining due (original due_amount
     * minus whatever has already been allocated against them).
     */
    public function getOutstandingGrnsProperty()
    {
        return GoodsReceivedNote::where('supplier_id', $this->supplier->id)
            ->where('due_amount', '>', 0)
            ->orderBy('received_date')
            ->orderBy('id')
            ->get()
            ->map(function ($grn) {
                $allocated = $grn->paymentAllocations()->sum('amount');
                $remaining = round($grn->due_amount - $allocated, 2);

                return [
                    'id' => $grn->id,
                    'grn_no' => $grn->grn_no,
                    'remaining' => $remaining,
                ];
            })
            ->filter(fn ($row) => $row['remaining'] > 0.01)
            ->values();
    }

    /**
     * $allocations is an array of ['grn_id' => int, 'amount' => float], one per
     * GRN the staff member chose to apply part of this payment to.
     */
    public function recordPayment(?float $amount, ?int $accountId, string $note = '', array $allocations = []): void
    {
        $this->authorize('record supplier payment');

        $this->supplier->refresh();

        $validated = Validator::make(
            ['amount' => $amount, 'account_id' => $accountId, 'note' => $note],
            [
                'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $this->supplier->dues_balance],
                'account_id' => 'required|exists:accounts,id',
                'note' => 'nullable|string|max:1000',
            ],
            [
                'amount.max' => 'Payment cannot exceed the current dues balance of ' . number_format($this->supplier->dues_balance, 2) . '.',
            ]
        )->validate();

        $account = Account::findOrFail($validated['account_id']);

        // --- Validate allocations server-side. Never trust what the browser sent. ---
        $outstanding = GoodsReceivedNote::where('supplier_id', $this->supplier->id)
            ->where('due_amount', '>', 0)
            ->get()
            ->keyBy('id')
            ->map(function ($grn) {
                $allocated = $grn->paymentAllocations()->sum('amount');
                return round($grn->due_amount - $allocated, 2);
            });

        $cleanAllocations = [];
        $allocatedTotal = 0;

        foreach ($allocations as $row) {
            $grnId = (int) ($row['grn_id'] ?? 0);
            $amt = round((float) ($row['amount'] ?? 0), 2);

            if ($amt <= 0) {
                continue;
            }

            if (! isset($outstanding[$grnId])) {
                $this->addError('allocations', 'One of the selected GRNs is no longer valid. Please close and reopen this form.');
                return;
            }

            if ($amt > $outstanding[$grnId] + 0.01) {
                $grn = GoodsReceivedNote::find($grnId);
                $this->addError('allocations', "Allocation to {$grn->grn_no} (" . number_format($amt, 2) . ") exceeds its remaining due (" . number_format($outstanding[$grnId], 2) . ").");
                return;
            }

            $cleanAllocations[] = ['grn_id' => $grnId, 'amount' => $amt];
            $allocatedTotal += $amt;
        }

        $allocatedTotal = round($allocatedTotal, 2);

        if (abs($allocatedTotal - $validated['amount']) > 0.01) {
            $this->addError('allocations', 'The amounts allocated to GRNs (' . number_format($allocatedTotal, 2) . ') must add up to exactly the payment amount (' . number_format($validated['amount'], 2) . ').');
            return;
        }

        DB::transaction(function () use ($validated, $account, $cleanAllocations) {
            $ledgerEntry = app(SupplierLedgerService::class)->record(
                supplier: $this->supplier,
                entryType: 'credit',
                amount: $validated['amount'],
                reference: null,
                note: $validated['note'] ?: 'Payment recorded',
                createdBy: auth()->id(),
            );

            app(AccountTransactionService::class)->record(
                account: $account,
                direction: 'out',
                amount: $validated['amount'],
                transactionable: $ledgerEntry,
                description: "Supplier payment: {$this->supplier->name}" . ($validated['note'] ? " — {$validated['note']}" : ''),
                createdBy: auth()->id(),
            );

            foreach ($cleanAllocations as $row) {
                SupplierPaymentAllocation::create([
                    'supplier_ledger_entry_id' => $ledgerEntry->id,
                    'goods_received_note_id' => $row['grn_id'],
                    'amount' => $row['amount'],
                    'created_by' => auth()->id(),
                ]);
            }
        });

        $this->supplier->refresh();
        $this->dispatch('payment-saved');
        $this->dispatch('toast', message: "Payment of " . number_format($validated['amount'], 2) . " recorded via {$account->name}. New balance: " . number_format($this->supplier->dues_balance, 2));
    }

    public function render()
    {
        $ledgerEntries = $this->supplier->ledgerEntries()
            ->with('createdBy')
            ->latest()
            ->paginate(15);

        $grns = GoodsReceivedNote::where('supplier_id', $this->supplier->id)
            ->latest('received_date')
            ->limit(15)
            ->get();

        return view('livewire.suppliers.supplier-detail', [
            'ledgerEntries' => $ledgerEntries,
            'grns' => $grns,
            'accounts' => Account::orderBy('id')->get(),
            'outstandingGrns' => $this->outstandingGrns,
        ]);
    }
}