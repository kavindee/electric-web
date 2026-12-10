<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Customer Dues Report</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Customers with an outstanding balance owed.</p>
    </div>

    <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 max-w-xs">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Outstanding</p>
            <p class="text-2xl font-semibold text-red-600 dark:text-red-400">{{ number_format($this->totalOutstanding, 2) }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.customer-dues.pdf') }}" target="_blank"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Print PDF
            </a>
            <button type="button" wire:click="exportCsv"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Export CSV
            </button>
        </div>
    </div>

    @if (count($this->chartData['labels']) > 0)
        <div wire:key="customer-dues-chart" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6" wire:ignore.self>
            <div class="relative h-56 max-w-2xl">
                <canvas x-data x-init="
                    new Chart($refs.canvas, {
                        type: 'bar',
                        data: {
                            labels: @js($this->chartData['labels']),
                            datasets: [
                                { label: 'Amount Owed', data: @js($this->chartData['amounts']), backgroundColor: '#1E5FD9' },
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                    })
                " x-ref="canvas"></canvas>
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Customer</th>
                    <th class="px-4 py-3 font-medium">Phone</th>
                    <th class="px-4 py-3 font-medium">Last Activity</th>
                    <th class="px-4 py-3 font-medium text-right">Amount Owed</th>
                    <th class="px-4 py-3 font-medium w-24"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($customers as $customer)
                    <tr wire:key="cust-dues-{{ $customer->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $customer->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $customer->phone ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $customer->last_activity ? \Illuminate\Support\Carbon::parse($customer->last_activity)->format('d M Y') : '—' }}</td>
                        <td class="px-4 py-3 text-right text-red-600 dark:text-red-400 font-medium">{{ number_format($customer->dues_balance, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('customers.show', $customer) }}" class="text-brand-blue hover:underline text-sm">View →</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">No outstanding customer dues.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>