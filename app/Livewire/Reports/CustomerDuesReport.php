<?php

namespace App\Livewire\Reports;

use App\Models\Customer;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerDuesReport extends Component
{
    use WithPagination;

    public function mount(): void
    {
        $this->authorize('view customer dues report');
    }

    public function getTotalOutstandingProperty(): float
    {
        return (float) Customer::where('dues_balance', '>', 0)->sum('dues_balance');
    }

    public function getChartDataProperty(): array
    {
        $top = Customer::where('dues_balance', '>', 0)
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
        $this->authorize('view customer dues report');

        $customers = Customer::where('dues_balance', '>', 0)->orderByDesc('dues_balance')->get();

        $lastActivity = \Illuminate\Support\Facades\DB::table('customer_ledger_entries')
            ->whereIn('customer_id', $customers->pluck('id'))
            ->selectRaw('customer_id, MAX(created_at) as last_activity')
            ->groupBy('customer_id')
            ->pluck('last_activity', 'customer_id');

        return response()->streamDownload(function () use ($customers, $lastActivity) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Customer', 'Phone', 'Amount Owed', 'Last Activity']);

            foreach ($customers as $c) {
                $last = $lastActivity[$c->id] ?? null;
                fputcsv($handle, [
                    $c->name,
                    $c->phone,
                    $c->dues_balance,
                    $last ? \Illuminate\Support\Carbon::parse($last)->format('Y-m-d H:i') : '—',
                ]);
            }

            fclose($handle);
        }, 'customer-dues-' . now()->toDateString() . '.csv');
    }


    public function render()
    {
        $customers = Customer::where('dues_balance', '>', 0)
            ->orderByDesc('dues_balance')
            ->paginate(20);

        $lastActivity = \Illuminate\Support\Facades\DB::table('customer_ledger_entries')
            ->whereIn('customer_id', $customers->pluck('id'))
            ->selectRaw('customer_id, MAX(created_at) as last_activity')
            ->groupBy('customer_id')
            ->pluck('last_activity', 'customer_id');

        $customers->each(function ($customer) use ($lastActivity) {
            $customer->last_activity = $lastActivity[$customer->id] ?? null;
        });

        return view('livewire.reports.customer-dues-report', [
            'customers' => $customers,
        ]);
    }
}