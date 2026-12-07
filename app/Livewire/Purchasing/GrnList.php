<?php

namespace App\Livewire\Purchasing;

use App\Models\GoodsReceivedNote;
use App\Models\Supplier;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class GrnList extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $supplierId = '';

    #[Url]
    public string $paymentStatus = '';

    public function mount(): void
    {
        $this->authorize('view grn');
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingSupplierId(): void { $this->resetPage(); }
    public function updatingPaymentStatus(): void { $this->resetPage(); }

    public function render()
    {
        $grns = GoodsReceivedNote::query()
            ->with('supplier')
            ->withSum('paymentAllocations', 'amount')
            ->when($this->search, fn ($q) => $q->where('grn_no', 'like', "%{$this->search}%"))
            ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
            ->when($this->paymentStatus, fn ($q) => $q->where('payment_status', $this->paymentStatus))
            ->latest('received_date')
            ->paginate(15);

        return view('livewire.purchasing.grn-list', [
            'grns' => $grns,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}