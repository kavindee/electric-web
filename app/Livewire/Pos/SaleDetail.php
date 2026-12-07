<?php

namespace App\Livewire\Pos;

use App\Models\PosSale;
use Livewire\Component;

class SaleDetail extends Component
{
    public PosSale $sale;

    public function mount(PosSale $sale): void
    {
        $this->authorize('view sales');

        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin / Manager']) && $sale->cashier_id !== auth()->id()) {
            abort(403, 'You can only view your own sales.');
        }

        $this->sale = $sale->load([
            'customer',
            'cashier',
            'items.item',
            'accountTransactions.account',
            'returns',
            'paymentAllocations.ledgerEntry',
        ]);
    }

    public function getAmountSettledProperty(): float
    {
        return round($this->sale->paymentAllocations->sum('amount'), 2);
    }

    public function getCurrentlyDueProperty(): float
    {
        return round($this->sale->due_amount - $this->amountSettled, 2);
    }

    public function render()
    {
        return view('livewire.pos.sale-detail');
    }
}