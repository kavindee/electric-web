<div>
    <a href="{{ route('pos.sales.show', $return->pos_sale_id) }}" class="text-sm text-brand-blue hover:underline mb-1 inline-block">← Back to Sale</a>

    <div class="flex-wrap gap-3 flex items-start justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $return->return_no }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                For <a href="{{ route('pos.sales.show', $return->pos_sale_id) }}" class="text-brand-blue hover:underline">{{ $return->sale->invoice_no }}</a>
                · {{ $return->sale->customer->name ?? 'Walk-in' }}
            </p>
        </div>
        <span class="px-3 py-1 rounded-full text-sm font-medium
            {{ $return->status === 'approved' ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : '' }}
            {{ $return->status === 'rejected' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' : '' }}
            {{ $return->status === 'pending_approval' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400' : '' }}">
            {{ ucfirst(str_replace('_', ' ', $return->status)) }}
        </span>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Requested By</p>
            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $return->requestedBy->name ?? '—' }}</p>
            <p class="text-xs text-gray-400 mt-0.5">{{ $return->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Reason</p>
            <p class="text-sm text-gray-900 dark:text-gray-100">{{ $return->reason ?: '—' }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Refund</p>
            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($return->total_refund_amount, 2) }}</p>
        </div>
    </div>

    @if ($return->status === 'approved')
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl p-4 mb-6">
            <p class="text-sm text-green-800 dark:text-green-300">
                Approved by <span class="font-medium">{{ $return->approvedBy->name ?? '—' }}</span>
                on {{ $return->approved_at?->format('d M Y, h:i A') }}
                — refund method: <span class="font-medium">{{ ucfirst(str_replace('_', ' ', $return->refund_method)) }}</span>
            </p>
        </div>
    @elseif ($return->status === 'rejected')
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl p-4 mb-6">
            <p class="text-sm text-red-800 dark:text-red-300">
                Rejected by <span class="font-medium">{{ $return->approvedBy->name ?? '—' }}</span>
                on {{ $return->approved_at?->format('d M Y, h:i A') }}
            </p>
        </div>
    @endif

    <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Items Returned</h2>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Item</th>
                    <th class="px-4 py-3 font-medium text-right">Qty Returned</th>
                    <th class="px-4 py-3 font-medium text-right">Refund Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach ($return->items as $line)
                    <tr>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">
                            {{ $line->saleItem->item->name ?? 'Deleted item' }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ $line->quantity_returned }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($line->refund_amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>