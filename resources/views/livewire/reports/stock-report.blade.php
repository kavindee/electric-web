<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Stock Report</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Current stock levels and valuation.</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex flex-wrap items-center gap-3">
            <select wire:model.live="categoryId"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" wire:model.live="lowStockOnly" class="rounded border-gray-300 dark:border-gray-600 text-brand-blue focus:ring-brand-blue">
                Low stock only
            </label>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.stock.pdf', ['category' => $categoryId, 'low_stock_only' => $lowStockOnly]) }}" target="_blank"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Print PDF
            </a>
            <button type="button" wire:click="exportCsv"
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Export CSV
            </button>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Items</p>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $this->summary['itemCount'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Units</p>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->summary['totalUnits']) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Stock Valuation</p>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->summary['totalValuation'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Low Stock Items</p>
            <p class="text-lg font-semibold {{ $this->summary['lowStockCount'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-gray-100' }}">{{ $this->summary['lowStockCount'] }}</p>
        </div>
    </div>

    <div wire:key="stock-chart-{{ $categoryId }}-{{ $lowStockOnly }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6" wire:ignore>
        <div class="relative h-56 max-w-2xl">
            <canvas x-data x-init="
                new Chart($refs.canvas, {
                    type: 'bar',
                    data: {
                        labels: @js($this->chartData['labels']),
                        datasets: [
                            { label: 'Valuation', data: @js($this->chartData['valuation']), backgroundColor: '#F7941E' },
                        ]
                    },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                })
            " x-ref="canvas"></canvas>
        </div>
    </div>

    <div class="mb-3">{{ $items->links() }}</div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Item</th>
                    <th class="px-4 py-3 font-medium">Category</th>
                    <th class="px-4 py-3 font-medium">Unit</th>
                    <th class="px-4 py-3 font-medium text-right">Stock</th>
                    <th class="px-4 py-3 font-medium text-right">Reorder At</th>
                    <th class="px-4 py-3 font-medium text-right">Cost Price</th>
                    <th class="px-4 py-3 font-medium text-right">Valuation</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($items as $item)
                    @php $isLow = $item->current_stock <= $item->reorder_level; @endphp
                    <tr wire:key="stock-{{ $item->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">
                            {{ $item->name }}
                            @if ($isLow)
                                <span class="ml-2 inline-flex items-center text-xs font-medium px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400">Low</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $item->category->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $item->unit->short_code ?? '—' }}</td>
                        <td class="px-4 py-3 text-right {{ $isLow ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-gray-900 dark:text-gray-100' }}">{{ $item->current_stock }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $item->reorder_level }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ number_format($item->cost_price, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100 font-medium">{{ number_format($item->current_stock * $item->cost_price, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-400">No items match this filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
</div>