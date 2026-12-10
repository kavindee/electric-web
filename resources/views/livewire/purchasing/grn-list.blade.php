<div>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Goods Received Notes</h1>
        @can('create grn')
            <a href="{{ route('purchasing.grn.create') }}" class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">
                + New GRN
            </a>
        @endcan
    </div>

    <div class="flex flex-wrap items-center gap-3 mb-4">
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Search GRN No..."
            class="w-48 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"
        >
        <select wire:model.live="supplierId" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Suppliers</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="paymentStatus" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Statuses</option>
            <option value="paid">Paid</option>
            <option value="credit">Credit</option>
            <option value="partial">Partial</option>
        </select>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">GRN No.</th>
                    <th class="px-4 py-3 font-medium">Supplier</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Total</th>
                    <th class="px-4 py-3 font-medium text-right">Due</th>
                    <th class="px-4 py-3 font-medium w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($grns as $grn)
                    @php
                        $statusStyles = [
                            'paid' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400',
                            'credit' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
                            'partial' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400',
                        ];
                    @endphp
                    <tr wire:key="grn-{{ $grn->id }}">
                        <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $grn->grn_no }}</td>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $grn->supplier->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $grn->received_date->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full {{ $statusStyles[$grn->payment_status] ?? '' }}">
                                {{ ucfirst($grn->payment_status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($grn->total_amount, 2) }}</td>
                        @php
                            $currentlyDue = round($grn->due_amount - ($grn->payment_allocations_sum_amount ?? 0), 2);
                        @endphp
                        <td class="px-4 py-3 text-right">
                            @if ($currentlyDue > 0.01)
                                <span class="text-red-600 dark:text-red-400 font-medium">{{ number_format($currentlyDue, 2) }}</span>
                            @elseif ($grn->due_amount > 0)
                                <span class="inline-flex items-center text-xs font-medium px-2 py-0.5 rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">Paid in full</span>
                            @else
                                <span class="text-gray-500 dark:text-gray-400">0.00</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('purchasing.grn.show', $grn->id) }}" class="text-brand-blue hover:underline text-sm font-medium">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-400">No goods received notes yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $grns->links() }}</div>
</div>