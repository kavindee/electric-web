<?php

namespace App\Livewire\Pos;

use App\Models\DayEndReconciliation;
use Livewire\Component;
use Livewire\WithPagination;

class DayEndHistory extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('view day-end history');
    }

    public function render()
    {
        $records = DayEndReconciliation::with('cashier')
            ->latest('business_date')
            ->paginate(20);

        return view('livewire.pos.day-end-history', [
            'records' => $records,
        ]);
    }
}