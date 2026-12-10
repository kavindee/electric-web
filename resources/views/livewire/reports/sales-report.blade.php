<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Sales Report</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Sales for the selected period.</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap gap-3">
            <input type="date" wire:model.live="fromDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <input type="date" wire:model.live="toDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <select wire:model.live="cashierId"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                <option value="">All Cashiers</option>
                @foreach ($cashiers as $cashier)
                    <option value="{{ $cashier->id }}">{{ $cashier->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.sales.pdf', ['from' => $fromDate, 'to' => $toDate, 'cashier' => $cashierId]) }}" target="_blank"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Print PDF
            </a>
            <button type="button" wire:click="exportCsv"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Export CSV
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Sales</p>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $this->summary['count'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Revenue</p>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->summary['revenue'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Discounts</p>
            <p class="text-lg font-semibold text-amber-600 dark:text-amber-400">{{ number_format($this->summary['discount'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Paid</p>
            <p class="text-lg font-semibold text-green-600 dark:text-green-400">{{ number_format($this->summary['paid'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Currently Due</p>
            <p class="text-lg font-semibold text-red-600 dark:text-red-400">{{ number_format($this->summary['due'], 2) }}</p>
        </div>
    </div>

    <div wire:key="sales-chart-{{ $fromDate }}-{{ $toDate }}-{{ $cashierId }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6" wire:ignore.self>
        <div class="relative h-56 max-w-2xl">
            <canvas x-data x-init="
                new Chart($refs.canvas, {
                    type: 'bar',
                    data: {
                        labels: @js($this->chartData['labels']),
                        datasets: [
                            { label: 'Revenue', data: @js($this->chartData['revenue']), backgroundColor: '#1E5FD9' },
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                })
            " x-ref="canvas"></canvas>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Invoice</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Customer</th>
                    <th class="px-4 py-3 font-medium">Cashier</th>
                    <th class="px-4 py-3 font-medium text-right">Total</th>
                    <th class="px-4 py-3 font-medium text-right">Paid</th>
                    <th class="px-4 py-3 font-medium text-right">Due</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($sales as $sale)
                    <tr wire:key="sale-{{ $sale->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">
                            <a href="{{ route('pos.sales.show', $sale) }}" class="text-brand-blue hover:underline">{{ $sale->invoice_no }}</a>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($sale->sale_date)->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $sale->customer->name ?? 'Walk-in' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $sale->cashier->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100 font-medium">{{ number_format($sale->total_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-green-600 dark:text-green-400">{{ number_format($sale->paid_amount, 2) }}</td>
                        @php
                            $currentlyDue = max(0, round($sale->due_amount - ($sale->payment_allocations_sum_amount ?? 0), 2));
                        @endphp
                        <td class="px-4 py-3 text-right">
                            @if ($currentlyDue > 0.01)
                                <span class="text-red-600 dark:text-red-400">{{ number_format($currentlyDue, 2) }}</span>
                            @elseif ($sale->due_amount > 0)
                                <span class="inline-flex items-center text-xs font-medium px-2 py-0.5 rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">Paid in full</span>
                            @else
                                <span class="text-gray-400">0.00</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                {{ ucfirst(str_replace('_', ' ', $sale->status)) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-400">No sales in this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    {{ $sales->links() }}
</div>