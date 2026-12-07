<?php

namespace App\Livewire\Purchasing;

use App\Models\GoodsReceivedNote;
use Livewire\Component;

class GrnDetail extends Component
{
    public GoodsReceivedNote $grn;

    public function mount(GoodsReceivedNote $grn): void
    {
        $this->authorize('view grn');
        $this->grn = $grn->load(['supplier', 'items.item', 'receivedBy', 'paymentAllocations.ledgerEntry']);
    }

    public function getAmountSettledProperty(): float
    {
        return round($this->grn->paymentAllocations->sum('amount'), 2);
    }

    public function getCurrentlyDueProperty(): float
    {
        return round($this->grn->due_amount - $this->amountSettled, 2);
    }

    public function render()
    {
        return view('livewire.purchasing.grn-detail');
    }
}