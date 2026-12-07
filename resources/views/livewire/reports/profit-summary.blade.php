<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Profit Summary</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Revenue minus cost of goods sold for the selected period.</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex flex-wrap gap-3">
            <input type="date" wire:model.live="fromDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <input type="date" wire:model.live="toDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.profit-summary.pdf', ['from' => $fromDate, 'to' => $toDate]) }}" target="_blank"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Print PDF
            </a>
            <button type="button" wire:click="exportCsv"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Export CSV
            </button>
        </div>
    </div>

    @if ($this->summary['untrackedLines'] > 0)
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4 text-sm text-amber-800 dark:text-amber-300 mb-6 max-w-2xl">
            {{ $this->summary['untrackedLines'] }} sale line(s) in this period have no recorded cost price and are excluded from the cost calculation below — profit may be understated.
        </div>
    @endif

    <div wire:key="profit-chart-{{ $fromDate }}-{{ $toDate }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mt-6 max-w-3xl" wire:ignore.self>
        <div class="relative h-56">
            <canvas x-data x-init="
                new Chart($refs.canvas, {
                    type: 'bar',
                    data: {
                        labels: @js($this->chartData['labels']),
                        datasets: [
                            { label: 'Revenue', data: @js($this->chartData['revenue']), backgroundColor: '#1E5FD9' },
                            { label: 'Cost', data: @js($this->chartData['cost']), backgroundColor: '#F7941E' },
                            { label: 'Profit', data: @js($this->chartData['profit']), backgroundColor: '#22C55E' },
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                })
            " x-ref="canvas"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 max-w-3xl">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Revenue</p>
            <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->summary['revenue'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Cost of Goods</p>
            <p class="text-2xl font-semibold text-red-600 dark:text-red-400">{{ number_format($this->summary['cogs'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Gross Profit</p>
            <p class="text-2xl font-semibold text-green-600 dark:text-green-400">{{ number_format($this->summary['profit'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Margin</p>
            <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $this->summary['margin'] }}%</p>
        </div>
    </div>
</div>