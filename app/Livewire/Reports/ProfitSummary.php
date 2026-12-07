<?php

namespace App\Livewire\Reports;

use App\Models\PosSaleItem;
use Livewire\Attributes\Url;
use Livewire\Component;

class ProfitSummary extends Component
{
    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    public function mount(): void
    {
        $this->authorize('view profit summary');
        $this->fromDate = $this->fromDate ?: now()->startOfMonth()->toDateString();
        $this->toDate = $this->toDate ?: now()->toDateString();
    }

    protected function query()
    {
        return PosSaleItem::query()
            ->whereHas('sale', function ($q) {
                $q->whereDate('sale_date', '>=', $this->fromDate)
                  ->whereDate('sale_date', '<=', $this->toDate)
                  ->where('status', '!=', 'returned');
            });
    }

    public function getSummaryProperty(): array
    {
        $lines = $this->query()->get(['quantity', 'line_total', 'cost_price_at_sale']);

        $revenue = (float) $lines->sum('line_total');

        $untracked = $lines->whereNull('cost_price_at_sale')->count();

        $cogs = (float) $lines
            ->whereNotNull('cost_price_at_sale')
            ->sum(fn ($l) => $l->quantity * $l->cost_price_at_sale);

        return [
            'revenue' => $revenue,
            'cogs' => $cogs,
            'profit' => $revenue - $cogs,
            'margin' => $revenue > 0 ? round((($revenue - $cogs) / $revenue) * 100, 1) : 0,
            'untrackedLines' => $untracked,
        ];
    }

    public function getChartDataProperty(): array
    {
        $lines = $this->query()->with('sale')->get(['pos_sale_id', 'quantity', 'line_total', 'cost_price_at_sale']);

        $grouped = $lines->groupBy(fn ($l) => \Illuminate\Support\Carbon::parse($l->sale->sale_date)->toDateString());

        $labels = $grouped->keys()->sort()->values();

        $revenue = $labels->map(fn ($d) => (float) $grouped[$d]->sum('line_total'))->values();
        $cost = $labels->map(fn ($d) => (float) $grouped[$d]->whereNotNull('cost_price_at_sale')->sum(fn ($l) => $l->quantity * $l->cost_price_at_sale))->values();
        $profit = $revenue->map(fn ($r, $i) => $r - $cost[$i])->values();

        return [
            'labels' => $labels->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d M'))->values(),
            'revenue' => $revenue,
            'cost' => $cost,
            'profit' => $profit,
        ];
    }

    public function exportCsv()
    {
        $this->authorize('view profit summary');

        $lines = $this->query()->with('sale')->get(['pos_sale_id', 'quantity', 'line_total', 'cost_price_at_sale']);

        $grouped = $lines->groupBy(fn ($l) => \Illuminate\Support\Carbon::parse($l->sale->sale_date)->toDateString());

        return response()->streamDownload(function () use ($grouped) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Date', 'Revenue', 'Cost of Goods', 'Gross Profit']);

            foreach ($grouped->sortKeys() as $date => $lines) {
                $revenue = (float) $lines->sum('line_total');
                $cost = (float) $lines->whereNotNull('cost_price_at_sale')->sum(fn ($l) => $l->quantity * $l->cost_price_at_sale);
                fputcsv($handle, [$date, $revenue, $cost, $revenue - $cost]);
            }

            fclose($handle);
        }, 'profit-summary-' . $this->fromDate . '-to-' . $this->toDate . '.csv');
    }

    public function render()
    {
        return view('livewire.reports.profit-summary');
    }
}