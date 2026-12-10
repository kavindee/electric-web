<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Low Stock Alerts</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Active items at or below their reorder level, most urgent first.</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    @barcodes<th class="px-4 py-3 font-medium">Barcode</th>@endbarcodes
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Category</th>
                    <th class="px-4 py-3 font-medium text-right">Current Stock</th>
                    <th class="px-4 py-3 font-medium text-right">Reorder Level</th>
                    <th class="px-4 py-3 font-medium text-right">Shortfall</th>
                    <th class="px-4 py-3 font-medium w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($items as $item)
                    <tr wire:key="low-stock-{{ $item->id }}">
                        @barcodes<td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $item->barcode }}</td>@endbarcodes
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $item->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $item->category->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-red-600 dark:text-red-400 font-medium">{{ $item->current_stock }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $item->reorder_level }}</td>
                        <td class="px-4 py-3 text-right">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full {{ $item->shortfall > 0 ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400' }}">
                                {{ $item->shortfall }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('inventory.items', ['search' => \App\Models\CompanySettings::barcodesEnabled() && $item->barcode ? $item->barcode : $item->name]) }}" class="text-brand-blue hover:underline text-sm font-medium">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-400">Nothing low on stock right now.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $items->links() }}
    </div>
</div>