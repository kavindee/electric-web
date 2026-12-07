<?php

namespace App\Livewire\Pos;

use App\Models\PosReturn;
use Livewire\Component;

class ReturnDetail extends Component
{
    public PosReturn $return;

    public function mount(PosReturn $return): void
    {
        $this->authorize('approve returns');

        $this->return = $return->load([
            'sale.customer',
            'requestedBy',
            'approvedBy',
            'items.saleItem.item',
        ]);
    }

    public function render()
    {
        return view('livewire.pos.return-detail');
    }
}