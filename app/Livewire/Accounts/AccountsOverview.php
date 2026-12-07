<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Models\AccountTransaction;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AccountsOverview extends Component
{
    use WithPagination;

    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    #[Url]
    public ?string $accountFilter = null;

    public function mount(): void
    {
        $this->authorize('view accounts');
    }

    public function updatedFromDate(): void
    {
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->resetPage();
    }

    public function updatedAccountFilter(): void
    {
        $this->resetPage();
    }

    protected function unsettledAmount(int $accountId): float
    {
        $transactions = AccountTransaction::where('account_id', $accountId)
            ->where('is_settled', false)
            ->get(['direction', 'amount']);

        return (float) $transactions->sum(
            fn ($t) => $t->direction === 'in' ? $t->amount : -$t->amount
        );
    }

    protected function transactionsQuery()
    {
        return AccountTransaction::with(['account', 'createdBy'])
            ->when($this->accountFilter, fn ($q) => $q->where('account_id', $this->accountFilter))
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate))
            ->orderByDesc('created_at');
    }

    public function render()
    {
        $accounts = Account::orderBy('id')->get()->map(function ($account) {
            $account->unsettled_amount = $this->unsettledAmount($account->id);
            return $account;
        });

        $transactions = $this->transactionsQuery()->paginate(20);

        return view('livewire.accounts.accounts-overview', [
            'accounts' => $accounts,
            'transactions' => $transactions,
        ]);
    }
}