<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use App\Services\ActivityLogService;

class CustomersList extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('view customers');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    #[On('customer-saved')]
    public function refreshList(): void
    {
        //
    }

    public function toggleActive(int $customerId): void
    {
        $this->authorize('edit customers');

        $customer = Customer::findOrFail($customerId);
        $customer->update(['is_active' => ! $customer->is_active]);

        $this->dispatch('toast', message: $customer->is_active
            ? "'{$customer->name}' is now active."
            : "'{$customer->name}' is now inactive.");
    }

    public function delete(int $customerId): void
    {
        $this->authorize('delete customers');

        $customer = Customer::findOrFail($customerId);

        $hasHistory = $customer->ledgerEntries()->exists()
            || \App\Models\PosSale::withTrashed()->where('customer_id', $customer->id)->exists();

        if ($hasHistory) {
            $this->dispatch('toast', message: "Can't delete '{$customer->name}' — it has transaction history. Deactivate it instead.");
            return;
        }

        $name = $customer->name;
        $customer->delete();

        app(ActivityLogService::class)->log(
            action: 'deleted',
            description: "Deleted customer '{$name}'",
        );

        $this->dispatch('toast', message: "'{$name}' deleted.");
    }

    public function render()
    {
        $customers = Customer::query()
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('phone', 'like', "%{$this->search}%");
            }))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.customers.customers-list', [
            'customers' => $customers,
        ]);
    }
}