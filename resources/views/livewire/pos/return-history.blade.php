<div>
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-4">Return History</h1>

    <div class="mb-4">
        <select wire:model.live="statusFilter" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Statuses</option>
            <option value="pending_approval">Pending Approval</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
        </select>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Return No.</th>
                    <th class="px-4 py-3 font-medium">Sale</th>
                    <th class="px-4 py-3 font-medium">Customer</th>
                    <th class="px-4 py-3 font-medium">Requested By</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Refund</th>
                    <th class="px-4 py-3 font-medium w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($returns as $return)
                    <tr wire:key="return-{{ $return->id }}">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $return->return_no }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('pos.sales.show', $return->pos_sale_id) }}" class="text-brand-blue hover:underline">{{ $return->sale->invoice_no ?? '—' }}</a>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $return->sale->customer->name ?? 'Walk-in' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $return->requestedBy->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $return->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs font-medium
                                {{ $return->status === 'approved' ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : '' }}
                                {{ $return->status === 'rejected' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' : '' }}
                                {{ $return->status === 'pending_approval' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400' : '' }}">
                                {{ ucfirst(str_replace('_', ' ', $return->status)) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($return->total_refund_amount, 2) }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('pos.returns.show', $return->id) }}" class="text-brand-blue hover:underline text-sm">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No returns yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $returns->links() }}</div>
</div>