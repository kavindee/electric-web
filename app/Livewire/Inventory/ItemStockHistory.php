<?php

namespace App\Livewire\Inventory;

use App\Models\Item;
use Livewire\Component;
use Livewire\WithPagination;

class ItemStockHistory extends Component
{
    use WithPagination;

    public Item $item;

    public function mount(Item $item): void
    {
        $this->authorize('view stock history');
        $this->item = $item;
    }

    public function render()
    {
        $movements = $this->item->stockMovements()
            ->with('createdBy')
            ->latest()
            ->paginate(20);

        return view('livewire.inventory.item-stock-history', [
            'movements' => $movements,
        ]);
    }
}