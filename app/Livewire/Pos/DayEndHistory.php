<?php

namespace App\Livewire\Pos;

use App\Models\DayEndReconciliation;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class DayEndHistory extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('view day-end history');
    }

    /** Figures for the edit popup, including what a recalculation would give. */
    public function editData(int $id): array
    {
        $record = $this->editableRecord($id);
        $drawer = DayEndReconciliation::drawer($record->business_date->format('Y-m-d'), $record->recalculationTime());

        return [
            'date' => $record->business_date->format('d M Y'),
            'actual' => (float) $record->actual_counted_cash,
            'note' => $record->note ?? '',
            'expected' => (float) $record->expected_cash,
            'recalculated' => $drawer['expected'],
            'lines' => collect($drawer['lines'])->map(fn ($amount, $label) => ['label' => $label, 'amount' => $amount])->values()->all(),
            'opening' => $drawer['opening'],
        ];
    }

    public function update(int $id, $actualCash, ?string $note, bool $recalculate): bool
    {
        $record = $this->editableRecord($id);

        $validated = Validator::make(
            ['actual_cash' => $actualCash, 'note' => $note],
            ['actual_cash' => 'required|numeric|min:0', 'note' => 'nullable|string|max:1000'],
        )->validate();

        $fields = ['expected_cash', 'actual_counted_cash', 'variance', 'note'];
        $before = $record->only($fields);

        if ($recalculate) {
            $until = $record->recalculationTime();
            $drawer = DayEndReconciliation::drawer($record->business_date->format('Y-m-d'), $until);
            $record->opening_float = $drawer['opening'];
            $record->expected_cash = $drawer['expected'];
            // The closing time marks which movements this record covers.
            $record->created_at = $until;
        }

        $record->actual_counted_cash = (float) $validated['actual_cash'];
        $record->variance = round((float) $validated['actual_cash'] - (float) $record->expected_cash, 2);
        $record->note = $validated['note'] ?: null;
        $record->save();

        app(ActivityLogService::class)->log(
            action: 'updated',
            description: "Edited day-end of {$record->business_date->format('d M Y')}" . ($recalculate ? ' (recalculated)' : ''),
            subject: $record,
            changes: ['before' => $before, 'after' => $record->only($fields)],
        );

        $this->dispatch('toast', message: 'Day-end updated.');

        return true;
    }

    private function editableRecord(int $id): DayEndReconciliation
    {
        abort_unless(auth()->user()->canEditDayEnd(), 403);

        $record = DayEndReconciliation::findOrFail($id);
        abort_unless($record->isLatest(), 403, 'Only the latest day-end can be edited.');

        return $record;
    }

    public function render()
    {
        $records = DayEndReconciliation::with('cashier')
            ->latest('business_date')
            ->paginate(20);

        return view('livewire.pos.day-end-history', [
            'records' => $records,
            'editableDate' => auth()->user()->canEditDayEnd()
                ? DayEndReconciliation::latest('business_date')->first()?->business_date->format('Y-m-d')
                : null,
        ]);
    }
}