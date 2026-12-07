<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Models\AccountSettlement;
use App\Models\AccountTransaction;
use App\Services\AccountTransactionService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class SettlementForm extends Component
{
    public ?int $account_id = null;
    public ?string $fromDate = null;
    public ?string $toDate = null;
    public string $note = '';

    public function mount(): void
    {
        $this->authorize('settle accounts');
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    protected function unsettledQuery()
    {
        if (! $this->account_id || ! $this->fromDate || ! $this->toDate) {
            return AccountTransaction::whereRaw('1 = 0'); // empty query builder, no preview yet
        }

        return AccountTransaction::where('account_id', $this->account_id)
            ->where('is_settled', false)
            ->whereDate('created_at', '>=', $this->fromDate)
            ->whereDate('created_at', '<=', $this->toDate);
    }

    public function getPreviewTransactionsProperty()
    {
        return $this->unsettledQuery()->orderBy('created_at')->get();
    }

    public function getPreviewTotalProperty(): float
    {
        return (float) $this->previewTransactions->sum(
            fn ($t) => $t->direction === 'in' ? $t->amount : -$t->amount
        );
    }

    public function confirm(): void
    {
        $this->authorize('settle accounts');

        $this->validate([
            'account_id' => 'required|exists:accounts,id',
            'fromDate' => 'required|date',
            'toDate' => 'required|date|after_or_equal:fromDate',
        ]);

        $sourceAccount = Account::findOrFail($this->account_id);

        if (in_array($sourceAccount->type, ['cash', 'bank'])) {
            $this->addError('account_id', 'Only Card or Koko accounts can be settled.');
            return;
        }

        $bank = Account::where('is_settlement_target', true)->first();
        if (! $bank) {
            $this->addError('account_id', 'No settlement target account (Bank) is configured.');
            return;
        }

        $transactionIds = $this->unsettledQuery()->pluck('id');

        if ($transactionIds->isEmpty()) {
            $this->addError('account_id', 'No unsettled transactions found in this date range.');
            return;
        }

        $totalAmount = $this->previewTotal;

        DB::transaction(function () use ($sourceAccount, $bank, $transactionIds, $totalAmount) {
            $settlement = AccountSettlement::create([
                'account_id' => $sourceAccount->id,
                'settled_to_account_id' => $bank->id,
                'total_amount' => $totalAmount,
                'from_date' => $this->fromDate,
                'to_date' => $this->toDate,
                'settled_by' => auth()->id(),
                'settled_at' => now(),
                'note' => $this->note ?: null,
            ]);

            AccountTransaction::whereIn('id', $transactionIds)->update([
                'is_settled' => true,
                'settlement_id' => $settlement->id,
            ]);

            $service = app(AccountTransactionService::class);

            $service->record(
                account: $sourceAccount,
                direction: 'out',
                amount: $totalAmount,
                transactionable: $settlement,
                description: "Settled to {$bank->name}",
                createdBy: auth()->id(),
                isSettled: true,
            );

            $service->record(
                account: $bank,
                direction: 'in',
                amount: $totalAmount,
                transactionable: $settlement,
                description: "Settlement from {$sourceAccount->name}",
                createdBy: auth()->id(),
                isSettled: true,
            );
        });

        $this->dispatch('toast', message: 'Settlement of ' . number_format($totalAmount, 2) . ' completed.');
        $this->reset(['account_id', 'note']);
        $this->fromDate = now()->startOfMonth()->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function render()
    {
        return view('livewire.accounts.settlement-form', [
            'settleableAccounts' => Account::whereIn('type', ['card', 'koko'])->orderBy('name')->get(),
        ]);
    }
}