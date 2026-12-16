<?php

namespace App\Livewire\Pos;

use App\Models\AccountTransaction;
use App\Models\DayEndReconciliation as DayEndModel;
use App\Models\PosReturn;
use App\Models\PosSale;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use App\Models\Expense;

class DayEndReconciliation extends Component
{
    public string $businessDate;
    public float $openingFloat = 0;
    public string $actualCash = '';
    public string $note = '';
    public bool $alreadyClosed = false;

    public function mount(): void
    {
        $this->authorize('perform day-end');
        $this->businessDate = now()->format('Y-m-d');
        $this->loadOpeningFloat();
        $this->checkAlreadyClosed();
    }

    public function updatedBusinessDate(): void
    {
        $this->loadOpeningFloat();
        $this->checkAlreadyClosed();
    }

    protected function loadOpeningFloat(): void
    {
        $previous = DayEndModel::where('cashier_id', auth()->id())
            ->where('business_date', '<', $this->businessDate)
            ->latest('business_date')
            ->first();

        $this->openingFloat = $previous ? (float) $previous->actual_counted_cash : 0;
    }

    protected function checkAlreadyClosed(): void
    {
        $this->alreadyClosed = DayEndModel::where('cashier_id', auth()->id())
            ->where('business_date', $this->businessDate)
            ->exists();
    }

    public function getExpectedCashProperty(): float
    {
        $cashSales = PosSale::whereDate('sale_date', $this->businessDate)
            ->whereHas('accountTransactions.account', fn ($q) => $q->where('type', 'cash'))
            ->with(['accountTransactions.account'])
            ->get()
            ->flatMap->accountTransactions
            ->filter(fn ($t) => $t->account->type === 'cash' && $t->direction === 'in')
            ->sum('amount');

        $cashRefunds = PosReturn::whereDate('approved_at', $this->businessDate)
            ->where('status', 'approved')
            ->whereHas('sale')
            ->get()
            ->sum(function ($return) {
                return AccountTransaction::where('transactionable_type', 'pos_return')
                    ->where('transactionable_id', $return->id)
                    ->whereHas('account', fn ($q) => $q->where('type', 'cash'))
                    ->sum('amount');
            });

        $cashExpenses = Expense::whereDate('expense_date', $this->businessDate)
            ->whereHas('account', fn ($q) => $q->where('type', 'cash'))
            ->sum('amount');

        return round($this->openingFloat + (float) $cashSales - (float) $cashRefunds - $cashExpenses, 2);
    }

    public function submit(): void
    {
        $this->authorize('perform day-end');

        if ($this->alreadyClosed) {
            $this->addError('actualCash', 'Day-end has already been completed for this date.');
            return;
        }

        $validated = Validator::make(
            ['actual_cash' => $this->actualCash],
            ['actual_cash' => 'required|numeric|min:0']
        )->validate();

        $expected = $this->expectedCash;
        $actual = (float) $validated['actual_cash'];
        $variance = round($actual - $expected, 2);

        $record = DayEndModel::create([
            'cashier_id' => auth()->id(),
            'business_date' => $this->businessDate,
            'opening_float' => $this->openingFloat,
            'expected_cash' => $expected,
            'actual_counted_cash' => $actual,
            'variance' => $variance,
            'note' => $this->note ?: null,
        ]);

        $this->alreadyClosed = true;
        $this->dispatch('day-end-completed', url: route('pos.dayend.slip', $record));
        $this->dispatch('toast', message: 'Day-end reconciliation saved. Variance: ' . number_format($variance, 2));
    }

    public function render()
    {
        return view('livewire.pos.day-end-reconciliation', [
            'closedRecord' => $this->alreadyClosed
                ? DayEndModel::where('cashier_id', auth()->id())->whereDate('business_date', $this->businessDate)->first()
                : null,
        ]);
    }
}