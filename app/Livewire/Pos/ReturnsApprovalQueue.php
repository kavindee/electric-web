<?php

namespace App\Livewire\Pos;

use App\Exceptions\InsufficientStockException;
use App\Models\Account;
use App\Models\PosReturn;
use App\Services\AccountTransactionService;
use App\Services\CustomerLedgerService;
use App\Services\StockMovementService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class ReturnsApprovalQueue extends Component
{
    public function mount(): void
    {
        $this->authorize('approve returns');
    }

    public function reject(int $returnId): void
    {
        $this->authorize('approve returns');

        $return = PosReturn::findOrFail($returnId);
        $return->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $this->dispatch('toast', message: "Return {$return->return_no} rejected.");
    }

    public function approve(int $returnId, string $refundMethod, ?int $refundAccountId = null): void
    {
        $this->authorize('approve returns');

        Validator::make(
            ['refund_method' => $refundMethod],
            ['refund_method' => 'required|in:original_method,cash,customer_credit']
        )->validate();

        $return = PosReturn::with(['items.saleItem.item', 'sale'])->findOrFail($returnId);

        if ($return->status !== 'pending_approval') {
            $this->addError('approve', 'This return has already been processed.');
            return;
        }

        if (in_array($refundMethod, ['original_method', 'cash']) && ! $refundAccountId) {
            $this->addError('approve', 'Select which account the refund is paid from.');
            return;
        }

        if ($refundMethod === 'customer_credit' && ! $return->sale->customer_id) {
            $this->addError('approve', 'This sale has no customer — cannot credit an account that does not exist.');
            return;
        }

        try {
            DB::transaction(function () use ($return, $refundMethod, $refundAccountId) {
                // 1. Restock each returned line
                foreach ($return->items as $returnItem) {
                    $item = $returnItem->saleItem->item;
                    app(StockMovementService::class)->record(
                        item: $item,
                        type: 'pos_return',
                        quantityChange: $returnItem->quantity_returned,
                        sourceable: $return,
                        note: "Returned via {$return->return_no}",
                        createdBy: auth()->id(),
                    );
                }

                // 2. Process the refund
                if ($refundMethod === 'customer_credit') {
                    app(CustomerLedgerService::class)->record(
                        customer: $return->sale->customer,
                        entryType: 'credit',
                        amount: $return->total_refund_amount,
                        reference: $return,
                        note: "Refund for {$return->return_no}",
                        createdBy: auth()->id(),
                    );
                } else {
                    $account = Account::findOrFail($refundAccountId);
                    app(AccountTransactionService::class)->record(
                        account: $account,
                        direction: 'out',
                        amount: $return->total_refund_amount,
                        transactionable: $return,
                        description: "Refund for {$return->return_no}",
                        createdBy: auth()->id(),
                    );
                }

                // 3. Update the return record
                $return->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'refund_method' => $refundMethod,
                    'approved_at' => now(),
                ]);

                // 4. Update the parent sale's status
                $sale = $return->sale;
                $totalSold = $sale->items->sum('quantity');
                $totalReturned = \App\Models\PosReturnItem::whereHas('return', fn ($q) => $q->where('pos_sale_id', $sale->id)->where('status', 'approved'))->sum('quantity_returned');

                $sale->update([
                    'status' => $totalReturned >= $totalSold ? 'returned' : 'partially_returned',
                ]);
            });
        } catch (InsufficientStockException $e) {
            $this->addError('approve', $e->getMessage());
            return;
        }

        $this->dispatch('toast', message: "Return {$return->return_no} approved and processed.");
    }

    public function render()
    {
        $pendingReturns = PosReturn::with(['sale.customer', 'requestedBy', 'items.saleItem.item'])
            ->where('status', 'pending_approval')
            ->latest()
            ->paginate(10);

        return view('livewire.pos.returns-approval-queue', [
            'pendingReturns' => $pendingReturns,
            'accounts' => Account::orderBy('name')->get(),
        ]);
    }
}