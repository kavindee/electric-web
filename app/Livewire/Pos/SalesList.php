<?php

namespace App\Livewire\Pos;

use App\Models\PosSale;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SalesList extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('view sales');
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatus(): void { $this->resetPage(); }

        public function render()
        {
            $sales = PosSale::query()
                ->with(['customer', 'cashier'])
                ->withSum('paymentAllocations', 'amount')
                ->when(! $this->canViewAllSales(), fn ($q) => $q->where('cashier_id', auth()->id()))
                ->when($this->search, fn ($q) => $q->where('invoice_no', 'like', "%{$this->search}%"))
                ->when(
                    $this->status === 'cancelled',
                    fn ($q) => $q->onlyTrashed(),
                    fn ($q) => $q->when(
                        $this->status,
                        fn ($q) => $q->where('status', $this->status),
                        fn ($q) => $q->withTrashed(),
                    ),
                )
                ->latest('sale_date')
                ->paginate(15);

            return view('livewire.pos.sales-list', [
                'sales' => $sales,
            ]);
        }

    protected function canViewAllSales(): bool
    {
        // Admin/Manager and Super Admin see all sales; Cashier sees only their own.
        return auth()->user()->hasAnyRole(['Super Admin', 'Admin / Manager']);
    }
}