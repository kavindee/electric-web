<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SupplierLedgerService
{
    /**
     * Record a supplier ledger entry (debit = we owe more, credit = we paid down)
     * and update the supplier's cached dues_balance. This is the ONLY place
     * dues_balance should ever be modified.
     */
    public function record(
        Supplier $supplier,
        string $entryType,      // 'debit' | 'credit'
        float $amount,
        ?Model $reference = null,
        ?string $note = null,
        ?int $createdBy = null,
    ): SupplierLedgerEntry {
        return DB::transaction(function () use ($supplier, $entryType, $amount, $reference, $note, $createdBy) {
            $lockedSupplier = Supplier::where('id', $supplier->id)->lockForUpdate()->firstOrFail();

            $currentBalance = (float) $lockedSupplier->dues_balance;
            $balanceAfter = $entryType === 'debit'
                ? $currentBalance + $amount
                : $currentBalance - $amount;

            $entry = SupplierLedgerEntry::create([
                'supplier_id' => $lockedSupplier->id,
                'entry_type' => $entryType,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'note' => $note,
                'created_by' => $createdBy ?? auth()->id(),
            ]);

            $lockedSupplier->update(['dues_balance' => $balanceAfter]);

            return $entry;
        });
    }
}