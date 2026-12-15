<?php

namespace App\Livewire\Reports;

use App\Models\AccountTransaction;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class DayBookReport extends Component
{
    use WithPagination;

    // A filter changed: go back to page 1, otherwise a page that no longer exists shows an empty table.
    public function updated(string $property): void
    {
        if (in_array($property, ['fromDate', 'toDate'], true)) {
            $this->resetPage();
        }
    }

    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    public function mount(): void
    {
        $this->authorize('view day book report');
        $this->fromDate = $this->fromDate ?: now()->toDateString();
        $this->toDate = $this->toDate ?: now()->toDateString();
    }

    protected function query()
    {
        return AccountTransaction::query()
            ->with(['account', 'createdBy'])
            ->when($this->fromDate, fn ($q) => $q->whereDate('created_at', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('created_at', '<=', $this->toDate));
    }

    public function getTotalInProperty(): float
    {
        return (float) (clone $this->query())->where('direction', 'in')->sum('amount');
    }

    public function getTotalOutProperty(): float
    {
        return (float) (clone $this->query())->where('direction', 'out')->sum('amount');
    }

    public function getChartDataProperty(): array
    {
        $rows = $this->query()->get(['created_at', 'direction', 'amount']);

        $grouped = $rows->groupBy(fn ($t) => $t->created_at->toDateString());

        $labels = $grouped->keys()->sort()->values();

        $inValues = $labels->map(fn ($date) => (float) $grouped[$date]->where('direction', 'in')->sum('amount'));
        $outValues = $labels->map(fn ($date) => (float) $grouped[$date]->where('direction', 'out')->sum('amount'));

        return [
            'labels' => $labels->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d M'))->values(),
            'in' => $inValues->values(),
            'out' => $outValues->values(),
        ];
    }

    public function exportCsv()
    {
        $this->authorize('view day book report');

        $rows = $this->query()->with(['account', 'createdBy'])->orderBy('created_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Account', 'Direction', 'Amount', 'Source', 'By']);

            foreach ($rows as $t) {
                fputcsv($handle, [
                    $t->created_at->format('Y-m-d H:i:s'),
                    $t->account->name,
                    $t->direction,
                    $t->amount,
                    $t->description ?: $t->transactionable_type,
                    $t->createdBy->name ?? '',
                ]);
            }

            fclose($handle);
        }, 'day-book-' . $this->fromDate . '-to-' . $this->toDate . '.csv');
    }


    public function render()
    {
        $transactions = $this->query()
            ->latest('created_at')
            ->paginate(25);

        return view('livewire.reports.day-book-report', [
            'transactions' => $transactions,
        ]);
    }
}