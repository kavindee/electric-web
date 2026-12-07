<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\AccountTransfer;

class AccountTransactionService
{
    /**
     * Record a money movement in/out of an account and update its cached
     * current_balance. This is the ONLY place current_balance should change.
     */
    public function record(
        Account $account,
        string $direction,      // 'in' | 'out'
        float $amount,
        ?Model $transactionable = null,
        ?string $description = null,
        ?int $createdBy = null,
        ?bool $isSettled = null, // null = auto-derive from account type (existing behavior, unchanged)
    ): AccountTransaction {
        return DB::transaction(function () use ($account, $direction, $amount, $transactionable, $description, $createdBy, $isSettled) {
            $lockedAccount = Account::where('id', $account->id)->lockForUpdate()->firstOrFail();

            $balanceChange = $direction === 'in' ? $amount : -$amount;
            $newBalance = (float) $lockedAccount->current_balance + $balanceChange;

            $resolvedIsSettled = $isSettled ?? in_array($lockedAccount->type, ['cash', 'bank']);

            $transaction = AccountTransaction::create([
                'account_id' => $lockedAccount->id,
                'direction' => $direction,
                'amount' => $amount,
                'is_settled' => $resolvedIsSettled,
                'transactionable_type' => $transactionable?->getMorphClass(),
                'transactionable_id' => $transactionable?->getKey(),
                'description' => $description,
                'created_by' => $createdBy ?? auth()->id(),
            ]);

            $lockedAccount->update(['current_balance' => $newBalance]);

            return $transaction;
        });
    }

    public function transfer(
        Account $from,
        Account $to,
        float $amount,
        string $reason,
        ?string $note,
        int $createdBy,
    ): AccountTransfer {
        return DB::transaction(function () use ($from, $to, $amount, $reason, $note, $createdBy) {
            $transfer = AccountTransfer::create([
                'from_account_id' => $from->id,
                'to_account_id' => $to->id,
                'amount' => $amount,
                'reason' => $reason,
                'note' => $note,
                'transferred_by' => $createdBy,
            ]);

            $this->record(
                account: $from,
                direction: 'out',
                amount: $amount,
                transactionable: $transfer,
                description: "Transfer to {$to->name}: {$reason}",
                createdBy: $createdBy,
            );

            $this->record(
                account: $to,
                direction: 'in',
                amount: $amount,
                transactionable: $transfer,
                description: "Transfer from {$from->name}: {$reason}",
                createdBy: $createdBy,
            );

            return $transfer;
        });
    }
}