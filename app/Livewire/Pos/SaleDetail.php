<?php

namespace App\Livewire\Pos;

use App\Exceptions\SaleCancellationException;
use App\Models\PosSale;
use App\Services\SaleCancellationService;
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
            'cancelledBy',
            'items.item',
            'accountTransactions.account',
            'returns',
            'paymentAllocations.ledgerEntry',
        ]);
    }

    public function cancelSale(string $reason): void
    {
        abort_unless(auth()->user()->canCancelSales(), 403);

        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            $this->addError('cancel', 'Please give a reason (up to 500 characters).');
            return;
        }

        try {
            app(SaleCancellationService::class)->cancel($this->sale, $reason, auth()->user());
        } catch (SaleCancellationException $e) {
            $this->addError('cancel', $e->getMessage());
            return;
        }

        session()->flash('cancelled', true);
        $this->redirect(route('pos.sales.show', $this->sale->id), navigate: false);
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
        $preview = ! $this->sale->trashed() && auth()->user()->canCancelSales()
            ? app(SaleCancellationService::class)->preview($this->sale)
            : null;

        return view('livewire.pos.sale-detail', ['preview' => $preview]);
    }
}