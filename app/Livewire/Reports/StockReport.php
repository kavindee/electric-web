<?php

namespace App\Livewire\Reports;

use App\Models\Item;
use App\Models\ItemCategory;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StockReport extends Component
{
    use WithPagination;

    // A filter changed: go back to page 1, otherwise a page that no longer exists shows an empty table.
    public function updated(string $property): void
    {
        if (in_array($property, ['categoryId', 'lowStockOnly'], true)) {
            $this->resetPage();
        }
    }

    #[Url]
    public ?int $categoryId = null;

    #[Url]
    public bool $lowStockOnly = false;

    public function mount(): void
    {
        $this->authorize('view stock report');
    }

    protected function query()
    {
        return Item::query()
            ->where('is_active', true)
            ->when($this->categoryId, fn ($q) => $q->where('item_category_id', $this->categoryId))
            ->when($this->lowStockOnly, fn ($q) => $q->whereColumn('current_stock', '<=', 'reorder_level'));
    }

    public function getSummaryProperty(): array
    {
        $rows = $this->query()->get(['current_stock', 'cost_price', 'reorder_level']);

        return [
            'itemCount' => $rows->count(),
            'totalUnits' => (int) $rows->sum('current_stock'),
            'totalValuation' => (float) $rows->sum(fn ($item) => $item->current_stock * $item->cost_price),
            'lowStockCount' => $rows->filter(fn ($item) => $item->current_stock <= $item->reorder_level)->count(),
        ];
    }

    public function getChartDataProperty(): array
    {
        $items = $this->query()->with('category')->get(['item_category_id', 'current_stock', 'cost_price']);

        $grouped = $items->groupBy(fn ($item) => $item->category->name ?? 'Uncategorized');

        return [
            'labels' => $grouped->keys()->values(),
            'valuation' => $grouped->map(fn ($group) => (float) $group->sum(fn ($item) => $item->current_stock * $item->cost_price))->values(),
        ];
    }

    public function exportCsv()
    {
        $this->authorize('view stock report');

        $items = $this->query()->with(['category', 'unit'])->orderBy('name')->get();

        return response()->streamDownload(function () use ($items) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Item', 'Category', 'Unit', 'Stock', 'Reorder At', 'Cost Price', 'Valuation']);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->name,
                    $item->category->name ?? '',
                    $item->unit->short_code ?? '',
                    $item->current_stock,
                    $item->reorder_level,
                    $item->cost_price,
                    $item->current_stock * $item->cost_price,
                ]);
            }

            fclose($handle);
        }, 'stock-report-' . now()->toDateString() . '.csv');
    }

    public function render()
    {
        $items = $this->query()
            ->with(['category', 'unit'])
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.reports.stock-report', [
            'items' => $items,
            'categories' => ItemCategory::orderBy('name')->get(),
        ]);
    }
}