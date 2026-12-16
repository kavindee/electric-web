<?php

namespace App\Livewire\Pos;

use App\Models\DayEndReconciliation as DayEndModel;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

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
        $previous = DayEndModel::previousClosing($this->businessDate);

        $this->openingFloat = $previous ? (float) $previous->actual_counted_cash : 0;
    }

    protected function checkAlreadyClosed(): void
    {
        $this->alreadyClosed = DayEndModel::whereDate('business_date', $this->businessDate)->exists();
    }

    public function getDrawerProperty(): array
    {
        return DayEndModel::drawer($this->businessDate);
    }

    public function getExpectedCashProperty(): float
    {
        return $this->drawer['expected'];
    }

    public function submit(): void
    {
        $this->authorize('perform day-end');

        if ($this->alreadyClosed) {
            $this->addError('actualCash', 'Day-end has already been completed for this date.');
            return;
        }

        $this->checkAlreadyClosed();
        if ($this->alreadyClosed) {
            $this->addError('actualCash', 'Day-end has already been completed for this date.');
            return;
        }

        if ($this->businessDate > now()->format('Y-m-d')) {
            $this->addError('actualCash', 'You cannot close a future date.');
            return;
        }

        if (DayEndModel::whereDate('business_date', '>', $this->businessDate)->exists()) {
            $this->addError('actualCash', 'A later date is already closed, so this date can no longer be closed.');
            return;
        }

        // The last closing may have changed since the page was opened.
        $this->loadOpeningFloat();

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
                ? DayEndModel::whereDate('business_date', $this->businessDate)->first()
                : null,
        ]);
    }
}