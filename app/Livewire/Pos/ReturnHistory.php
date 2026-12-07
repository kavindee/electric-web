<?php

namespace App\Livewire\Pos;

use App\Models\PosReturn;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ReturnHistory extends Component
{
    use WithPagination;

    #[Url]
    public string $statusFilter = '';

    public function mount(): void
    {
        $this->authorize('approve returns');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $returns = PosReturn::with(['sale.customer', 'requestedBy', 'approvedBy'])
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.pos.return-history', [
            'returns' => $returns,
        ]);
    }
}