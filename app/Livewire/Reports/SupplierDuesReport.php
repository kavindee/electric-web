<?php

namespace App\Livewire\Reports;

use App\Models\Supplier;
use Livewire\Component;
use Livewire\WithPagination;

class SupplierDuesReport extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('view supplier dues report');
    }

    public function getTotalOutstandingProperty(): float
    {
        return (float) Supplier::where('dues_balance', '>', 0)->sum('dues_balance');
    }

    public function getChartDataProperty(): array
    {
        $top = Supplier::where('dues_balance', '>', 0)
            ->orderByDesc('dues_balance')
            ->limit(10)
            ->get(['name', 'dues_balance']);

        return [
            'labels' => $top->pluck('name')->values(),
            'amounts' => $top->pluck('dues_balance')->map(fn ($v) => (float) $v)->values(),
        ];
    }

    public function exportCsv()
    {
        $this->authorize('view supplier dues report');

        $suppliers = Supplier::where('dues_balance', '>', 0)->orderByDesc('dues_balance')->get();

        $lastActivity = \Illuminate\Support\Facades\DB::table('supplier_ledger_entries')
            ->whereIn('supplier_id', $suppliers->pluck('id'))
            ->selectRaw('supplier_id, MAX(created_at) as last_activity')
            ->groupBy('supplier_id')
            ->pluck('last_activity', 'supplier_id');

        return response()->streamDownload(function () use ($suppliers, $lastActivity) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Supplier', 'Phone', 'Amount Owed', 'Last Activity']);

            foreach ($suppliers as $s) {
                $last = $lastActivity[$s->id] ?? null;
                fputcsv($handle, [
                    $s->name,
                    $s->phone,
                    $s->dues_balance,
                    $last ? \Illuminate\Support\Carbon::parse($last)->format('Y-m-d H:i') : '—',
                ]);
            }

            fclose($handle);
        }, 'supplier-dues-' . now()->toDateString() . '.csv');
    }


    public function render()
    {
        $suppliers = Supplier::where('dues_balance', '>', 0)
            ->orderByDesc('dues_balance')
            ->paginate(20);

        $lastActivity = \Illuminate\Support\Facades\DB::table('supplier_ledger_entries')
            ->whereIn('supplier_id', $suppliers->pluck('id'))
            ->selectRaw('supplier_id, MAX(created_at) as last_activity')
            ->groupBy('supplier_id')
            ->pluck('last_activity', 'supplier_id');

        $suppliers->each(function ($supplier) use ($lastActivity) {
            $supplier->last_activity = $lastActivity[$supplier->id] ?? null;
        });

        return view('livewire.reports.supplier-dues-report', [
            'suppliers' => $suppliers,
        ]);
    }
}