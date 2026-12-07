<?php

namespace App\Livewire\Customers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerPaymentAllocation;
use App\Models\PosSale;
use App\Services\AccountTransactionService;
use App\Services\CustomerLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class CustomerDetail extends Component
{
    public Customer $customer;

    public function mount(Customer $customer): void
    {
        $this->authorize('view customers');
        $this->customer = $customer;
    }

    public function clearErrors(): void
    {
        $this->resetErrorBag();
    }

    /**
     * Invoices still owing money, with their TRUE remaining due (original due_amount
     * minus whatever has already been allocated against them) — not the frozen
     * checkout-time due_amount alone.
     */
    public function getOutstandingInvoicesProperty()
    {
        return PosSale::where('customer_id', $this->customer->id)
            ->where('due_amount', '>', 0)
            ->orderBy('sale_date')
            ->orderBy('id')
            ->get()
            ->map(function ($sale) {
                $allocated = $sale->paymentAllocations()->sum('amount');
                $remaining = round($sale->due_amount - $allocated, 2);

                return [
                    'id' => $sale->id,
                    'invoice_no' => $sale->invoice_no,
                    'remaining' => $remaining,
                ];
            })
            ->filter(fn ($row) => $row['remaining'] > 0.01)
            ->values();
    }

    /**
     * $allocations is an array of ['sale_id' => int, 'amount' => float], one per
     * invoice the staff member chose to apply part of this payment to.
     */
    public function recordPayment(?float $amount, ?int $accountId, string $note = '', array $allocations = []): void
    {
        $this->authorize('record customer payment');

        $this->customer->refresh();

        $validated = Validator::make(
            ['amount' => $amount, 'account_id' => $accountId, 'note' => $note],
            [
                'amount' => ['required', 'numeric', 'min:0.01', 'max:' . $this->customer->dues_balance],
                'account_id' => 'required|exists:accounts,id',
                'note' => 'nullable|string|max:1000',
            ],
            [
                'amount.max' => 'Payment cannot exceed the current dues balance of ' . number_format($this->customer->dues_balance, 2) . '.',
            ]
        )->validate();

        $account = Account::findOrFail($validated['account_id']);

        // --- Validate allocations server-side. Never trust what the browser sent. ---
        $outstanding = PosSale::where('customer_id', $this->customer->id)
            ->where('due_amount', '>', 0)
            ->get()
            ->keyBy('id')
            ->map(function ($sale) {
                $allocated = $sale->paymentAllocations()->sum('amount');
                return round($sale->due_amount - $allocated, 2);
            });

        $cleanAllocations = [];
        $allocatedTotal = 0;

        foreach ($allocations as $row) {
            $saleId = (int) ($row['sale_id'] ?? 0);
            $amt = round((float) ($row['amount'] ?? 0), 2);

            if ($amt <= 0) {
                continue;
            }

            if (! isset($outstanding[$saleId])) {
                $this->addError('allocations', 'One of the selected invoices is no longer valid. Please close and reopen this form.');
                return;
            }

            if ($amt > $outstanding[$saleId] + 0.01) {
                $sale = PosSale::find($saleId);
                $this->addError('allocations', "Allocation to {$sale->invoice_no} (" . number_format($amt, 2) . ") exceeds its remaining due (" . number_format($outstanding[$saleId], 2) . ").");
                return;
            }

            $cleanAllocations[] = ['sale_id' => $saleId, 'amount' => $amt];
            $allocatedTotal += $amt;
        }

        $allocatedTotal = round($allocatedTotal, 2);

        if (abs($allocatedTotal - $validated['amount']) > 0.01) {
            $this->addError('allocations', 'The amounts allocated to invoices (' . number_format($allocatedTotal, 2) . ') must add up to exactly the payment amount (' . number_format($validated['amount'], 2) . ').');
            return;
        }

        DB::transaction(function () use ($validated, $account, $cleanAllocations) {
            $ledgerEntry = app(CustomerLedgerService::class)->record(
                customer: $this->customer,
                entryType: 'credit',
                amount: $validated['amount'],
                reference: null,
                note: $validated['note'] ?: 'Payment recorded',
                createdBy: auth()->id(),
            );

            app(AccountTransactionService::class)->record(
                account: $account,
                direction: 'in',
                amount: $validated['amount'],
                transactionable: $ledgerEntry,
                description: "Customer payment: {$this->customer->name}" . ($validated['note'] ? " — {$validated['note']}" : ''),
                createdBy: auth()->id(),
            );

            foreach ($cleanAllocations as $row) {
                CustomerPaymentAllocation::create([
                    'customer_ledger_entry_id' => $ledgerEntry->id,
                    'pos_sale_id' => $row['sale_id'],
                    'amount' => $row['amount'],
                    'created_by' => auth()->id(),
                ]);
            }
        });

        $this->customer->refresh();
        $this->dispatch('payment-saved');
        $this->dispatch('toast', message: "Payment of " . number_format($validated['amount'], 2) . " recorded via {$account->name}. New balance: " . number_format($this->customer->dues_balance, 2));
    }

    public function render()
    {
        $ledgerEntries = $this->customer->ledgerEntries()
            ->with('createdBy')
            ->latest()
            ->paginate(15);

        $purchases = PosSale::where('customer_id', $this->customer->id)
            ->latest('sale_date')
            ->limit(15)
            ->get();

        return view('livewire.customers.customer-detail', [
            'ledgerEntries' => $ledgerEntries,
            'purchases' => $purchases,
            'accounts' => Account::orderBy('id')->get(),
            'outstandingInvoices' => $this->outstandingInvoices,
        ]);
    }
}