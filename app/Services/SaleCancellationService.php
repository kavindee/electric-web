<?php

namespace App\Services;

use App\Exceptions\SaleCancellationException;
use App\Models\Customer;
use App\Models\Item;
use App\Models\PosSale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaleCancellationService
{
    /**
     * Undo a sale: stock goes back, money leaves the account it went into and
     * any credit is removed. The sale itself is kept, marked as cancelled.
     *
     * @throws SaleCancellationException when undoing it would double count
     */
    public function cancel(PosSale $sale, string $reason, User $user): void
    {
        DB::transaction(function () use ($sale, $reason, $user) {
            // Lock the row so two people cannot cancel the same bill at once.
            $sale = PosSale::withTrashed()->lockForUpdate()->findOrFail($sale->id);

            $this->ensureCancellable($sale);

            foreach ($sale->items as $line) {
                $item = Item::find($line->item_id);

                if (! $item) {
                    throw new SaleCancellationException('An item on this bill has since been deleted, so its stock cannot be put back.');
                }

                app(StockMovementService::class)->record(
                    item: $item,
                    type: 'sale_cancel',
                    quantityChange: $line->quantity,
                    sourceable: $sale,
                    note: "Cancelled {$sale->invoice_no}",
                    createdBy: $user->id,
                );
            }

            foreach ($sale->accountTransactions()->with('account')->where('direction', 'in')->get() as $payment) {
                // Card and similar money that is cancelled must never be settled to the bank.
                $payment->update(['is_settled' => true]);

                app(AccountTransactionService::class)->record(
                    account: $payment->account,
                    direction: 'out',
                    amount: (float) $payment->amount,
                    transactionable: $sale,
                    description: "Cancelled sale {$sale->invoice_no}",
                    createdBy: $user->id,
                    isSettled: true,
                );
            }

            if ((float) $sale->due_amount > 0 && $sale->customer_id) {
                app(CustomerLedgerService::class)->record(
                    customer: Customer::findOrFail($sale->customer_id),
                    entryType: 'credit',
                    amount: (float) $sale->due_amount,
                    reference: $sale,
                    note: "Cancelled sale {$sale->invoice_no}",
                    createdBy: $user->id,
                );
            }

            $sale->update(['cancelled_by' => $user->id, 'cancel_reason' => $reason]);
            $sale->delete();

            app(ActivityLogService::class)->log(
                action: 'deleted',
                description: "Cancelled sale {$sale->invoice_no} (" . number_format($sale->total_amount, 2) . "): {$reason}",
                subject: $sale,
            );
        });
    }

    private function ensureCancellable(PosSale $sale): void
    {
        if ($sale->trashed()) {
            throw new SaleCancellationException('This sale is already cancelled.');
        }

        if ($sale->returns()->where('status', '!=', 'rejected')->exists()) {
            throw new SaleCancellationException('This bill has a return, so it cannot be cancelled.');
        }

        if ($sale->paymentAllocations()->exists()) {
            throw new SaleCancellationException('The customer has already paid towards this bill, so it cannot be cancelled.');
        }

        $settled = $sale->accountTransactions()
            ->whereHas('account', fn ($q) => $q->whereNotIn('type', ['cash', 'bank']))
            ->where(fn ($q) => $q->where('is_settled', true)->orWhereNotNull('settlement_id'))
            ->exists();

        if ($settled) {
            throw new SaleCancellationException('Its card or online payment has already been settled to the bank, so it cannot be cancelled.');
        }
    }
}
