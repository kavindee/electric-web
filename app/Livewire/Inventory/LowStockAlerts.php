<?php

namespace App\Livewire\Inventory;

use App\Models\Item;
use Livewire\Component;
use Livewire\WithPagination;

class LowStockAlerts extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('view low stock alerts');
    }

    public function render()
    {
        $items = Item::query()
            ->with(['category', 'unit'])
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->selectRaw('*, (reorder_level - current_stock) as shortfall')
            ->orderByDesc('shortfall')
            ->paginate(20);

        return view('livewire.inventory.low-stock-alerts', [
            'items' => $items,
        ]);
    }
}