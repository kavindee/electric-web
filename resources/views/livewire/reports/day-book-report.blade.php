<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Day Book</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Every money movement across all accounts for the selected period.</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap gap-3">
            <input type="date" wire:model.live="fromDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <input type="date" wire:model.live="toDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.daybook.pdf', ['from' => $fromDate, 'to' => $toDate]) }}" target="_blank"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Print PDF
            </a>
            <button type="button" wire:click="exportCsv"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Export CSV
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-6 max-w-xl">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total In</p>
            <p class="text-xl font-semibold text-green-600 dark:text-green-400">{{ number_format($this->totalIn, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Out</p>
            <p class="text-xl font-semibold text-red-600 dark:text-red-400">{{ number_format($this->totalOut, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Net</p>
            <p class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->totalIn - $this->totalOut, 2) }}</p>
        </div>
    </div>

    <div wire:key="daybook-chart-{{ $fromDate }}-{{ $toDate }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6" wire:ignore.self>
        <div class="relative h-56 max-w-2xl">
            <canvas x-data x-init="
                new Chart($refs.canvas, {
                    type: 'line',
                    data: {
                        labels: @js($this->chartData['labels']),
                        datasets: [
                            { label: 'In', data: @js($this->chartData['in']), borderColor: '#1E5FD9', backgroundColor: '#1E5FD920', tension: 0.3 },
                            { label: 'Out', data: @js($this->chartData['out']), borderColor: '#F7941E', backgroundColor: '#F7941E20', tension: 0.3 },
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                })
            " x-ref="canvas"></canvas>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Account</th>
                    <th class="px-4 py-3 font-medium">Direction</th>
                    <th class="px-4 py-3 font-medium text-right">Amount</th>
                    <th class="px-4 py-3 font-medium">Source</th>
                    <th class="px-4 py-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($transactions as $t)
                    <tr wire:key="daybook-{{ $t->id }}">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $t->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $t->account->name }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full {{ $t->direction === 'in' ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                                {{ $t->direction === 'in' ? 'In' : 'Out' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right {{ $t->direction === 'in' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }} font-medium">
                            {{ $t->direction === 'in' ? '+' : '−' }}{{ number_format($t->amount, 2) }}
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $t->description ?: ($t->transactionable_type ?: '—') }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $t->createdBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">No transactions in this period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $transactions->links() }}
</div>