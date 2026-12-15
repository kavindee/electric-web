<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Models\AccountTransaction;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionHistory extends Component
{
    use WithPagination;

    // A filter changed: go back to page 1, otherwise a page that no longer exists shows an empty table.
    public function updated(string $property): void
    {
        if (in_array($property, ['fromDate', 'toDate'], true)) {
            $this->resetPage();
        }
    }

    public Account $account;

    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    public function mount(Account $account): void
    {
        $this->authorize('view account transactions');
        $this->account = $account;
    }

    /**
     * Compute running balance across ALL transactions (unfiltered),
     * then apply the date filter afterward so "balance as of this row"
     * stays correct even when viewing a narrower window.
     */
    protected function withRunningBalance()
    {
        $all = AccountTransaction::where('account_id', $this->account->id)
            ->with('createdBy')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $running = 0;
        $all = $all->map(function ($t) use (&$running) {
            $running += $t->direction === 'in' ? (float) $t->amount : -(float) $t->amount;
            $t->running_balance = $running;
            return $t;
        });

        return $all
            ->when($this->fromDate, fn ($c) => $c->filter(fn ($t) => $t->created_at->toDateString() >= $this->fromDate))
            ->when($this->toDate, fn ($c) => $c->filter(fn ($t) => $t->created_at->toDateString() <= $this->toDate))
            ->reverse()
            ->values();
    }

    public function render()
    {
        $all = $this->withRunningBalance();

        $page = request()->query('page', 1);
        $perPage = 20;
        $transactions = new \Illuminate\Pagination\LengthAwarePaginator(
            $all->forPage($page, $perPage),
            $all->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('livewire.accounts.transaction-history', [
            'transactions' => $transactions,
        ]);
    }
}