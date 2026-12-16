<div>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('inventory.items') }}" class="text-sm text-brand-blue hover:underline mb-1 inline-block">← Back to Items</a>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Stock History — {{ $item->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                @barcodes Barcode: <span class="font-mono">{{ $item->barcode }}</span> · @endbarcodes Current stock: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $item->current_stock }}</span>
            </p>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium text-right">Change</th>
                    <th class="px-4 py-3 font-medium text-right">Balance After</th>
                    <th class="px-4 py-3 font-medium">Note</th>
                    <th class="px-4 py-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($movements as $movement)
                    @php
                        $typeStyles = [
                            'supplier_receipt' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400',
                            'pos_sale' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                            'pos_return' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-400',
                            'sale_cancel' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
                            'stock_adjustment' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400',
                        ];
                        $typeLabels = [
                            'supplier_receipt' => 'Supplier Receipt',
                            'pos_sale' => 'Sale',
                            'pos_return' => 'Return',
                            'stock_adjustment' => 'Manual Adjustment',
                            'sale_cancel' => 'Cancelled Sale',
                        ];
                    @endphp
                    <tr wire:key="movement-{{ $movement->id }}">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $movement->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full {{ $typeStyles[$movement->type] ?? 'bg-gray-100 text-gray-600' }}">
                                {{ $typeLabels[$movement->type] ?? $movement->type }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-medium {{ $movement->quantity_change >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ $movement->quantity_change }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ $movement->quantity_after }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $movement->note ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $movement->createdBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">No stock movements yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $movements->links() }}
    </div>
</div>