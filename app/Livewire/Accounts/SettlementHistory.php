<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use App\Models\AccountSettlement;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SettlementHistory extends Component
{
    use WithPagination;

    // A filter changed: go back to page 1, otherwise a page that no longer exists shows an empty table.
    public function updated(string $property): void
    {
        if (in_array($property, ['filterAccountId'], true)) {
            $this->resetPage();
        }
    }

    #[Url]
    public ?int $filterAccountId = null;

    public function mount(): void
    {
        $this->authorize('view settlement history');
    }

    public function render()
    {
        $settlements = AccountSettlement::query()
            ->with(['account', 'settledToAccount', 'settledBy'])
            ->when($this->filterAccountId, fn ($q) => $q->where('account_id', $this->filterAccountId))
            ->latest('settled_at')
            ->paginate(15);

        return view('livewire.accounts.settlement-history', [
            'settlements' => $settlements,
            'settleableAccounts' => Account::whereIn('type', ['card', 'koko'])->orderBy('name')->get(),
        ]);
    }
}