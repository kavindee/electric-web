<?php

namespace App\Livewire\Reports;

use App\Models\PosSale;
use App\Models\User;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReport extends Component
{
    use WithPagination;

    // A filter changed: go back to page 1, otherwise a page that no longer exists shows an empty table.
    public function updated(string $property): void
    {
        if (in_array($property, ['fromDate', 'toDate', 'cashierId'], true)) {
            $this->resetPage();
        }
    }

    #[Url]
    public ?string $fromDate = null;

    #[Url]
    public ?string $toDate = null;

    #[Url]
    public ?int $cashierId = null;

    public function mount(): void
    {
        $this->authorize('view sales report');
        $this->fromDate = $this->fromDate ?: now()->startOfMonth()->toDateString();
        $this->toDate = $this->toDate ?: now()->toDateString();
    }

    protected function query()
    {
        return PosSale::query()
            ->withSum('paymentAllocations', 'amount')
            ->when($this->fromDate, fn ($q) => $q->whereDate('sale_date', '>=', $this->fromDate))
            ->when($this->toDate, fn ($q) => $q->whereDate('sale_date', '<=', $this->toDate))
            ->when($this->cashierId, fn ($q) => $q->where('cashier_id', $this->cashierId));
    }

    public function getSummaryProperty(): array
    {
        $rows = $this->query()->get(['id', 'subtotal', 'discount_amount', 'total_amount', 'paid_amount', 'due_amount']);

        $currentlyDue = $rows->sum(fn ($s) => max(0, $s->due_amount - ($s->payment_allocations_sum_amount ?? 0)));

        return [
            'count' => $rows->count(),
            'revenue' => (float) $rows->sum('total_amount'),
            'discount' => (float) $rows->sum('discount_amount'),
            'paid' => (float) $rows->sum('paid_amount'),
            'due' => (float) round($currentlyDue, 2),
        ];
    }

    public function getChartDataProperty(): array
    {
        $rows = $this->query()->get(['sale_date', 'total_amount']);

        $grouped = $rows->groupBy(fn ($s) => \Illuminate\Support\Carbon::parse($s->sale_date)->toDateString());

        $labels = $grouped->keys()->sort()->values();

        return [
            'labels' => $labels->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d M'))->values(),
            'revenue' => $labels->map(fn ($d) => (float) $grouped[$d]->sum('total_amount'))->values(),
        ];
    }

    public function exportCsv()
    {
        $this->authorize('view sales report');

        $sales = $this->query()->with(['customer', 'cashier'])->latest('sale_date')->get();

        return response()->streamDownload(function () use ($sales) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice', 'Date', 'Customer', 'Cashier', 'Subtotal', 'Discount', 'Total', 'Paid', 'Due', 'Status']);

            foreach ($sales as $s) {
                $currentlyDue = max(0, round($s->due_amount - ($s->payment_allocations_sum_amount ?? 0), 2));

                fputcsv($handle, [
                    $s->invoice_no,
                    \Illuminate\Support\Carbon::parse($s->sale_date)->format('Y-m-d'),
                    $s->customer->name ?? 'Walk-in',
                    $s->cashier->name ?? '',
                    $s->subtotal,
                    $s->discount_amount,
                    $s->total_amount,
                    $s->paid_amount,
                    $currentlyDue,
                    $s->status,
                ]);
            }

            fclose($handle);
        }, 'sales-report-' . $this->fromDate . '-to-' . $this->toDate . '.csv');
    }


    public function render()
    {
        $sales = $this->query()
            ->with(['customer', 'cashier'])
            ->latest('sale_date')
            ->paginate(20);

        return view('livewire.reports.sales-report', [
            'sales' => $sales,
            'cashiers' => User::orderBy('name')->get(),
        ]);
    }
}