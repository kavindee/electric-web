<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CustomerLedgerService
{
    /**
     * Record a customer ledger entry (debit = customer owes more, credit = paid down)
     * and update the customer's cached dues_balance. This is the ONLY place
     * dues_balance should ever be modified.
     */
    public function record(
        Customer $customer,
        string $entryType,      // 'debit' | 'credit'
        float $amount,
        ?Model $reference = null,
        ?string $note = null,
        ?int $createdBy = null,
    ): CustomerLedgerEntry {
        return DB::transaction(function () use ($customer, $entryType, $amount, $reference, $note, $createdBy) {
            $lockedCustomer = Customer::where('id', $customer->id)->lockForUpdate()->firstOrFail();

            $currentBalance = (float) $lockedCustomer->dues_balance;
            $balanceAfter = $entryType === 'debit'
                ? $currentBalance + $amount
                : $currentBalance - $amount;

            $entry = CustomerLedgerEntry::create([
                'customer_id' => $lockedCustomer->id,
                'entry_type' => $entryType,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => $createdBy ?? auth()->id(),
            ]);

            $lockedCustomer->update(['dues_balance' => $balanceAfter]);

            return $entry;
        });
    }
}