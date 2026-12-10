<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Settlement History</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Past Card/Koko settlements to Bank.</p>
    </div>

    <div class="flex flex-wrap gap-3 mb-4">
        <select wire:model.live="filterAccountId"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Accounts</option>
            @foreach ($settleableAccounts as $acc)
                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Settled At</th>
                    <th class="px-4 py-3 font-medium">From</th>
                    <th class="px-4 py-3 font-medium">To</th>
                    <th class="px-4 py-3 font-medium text-right">Amount</th>
                    <th class="px-4 py-3 font-medium">Date Range</th>
                    <th class="px-4 py-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($settlements as $s)
                    <tr wire:key="settlement-{{ $s->id }}">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $s->settled_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $s->account->name }}</td>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $s->settledToAccount->name }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-gray-100">{{ number_format($s->total_amount, 2) }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $s->from_date->format('d M') }} – {{ $s->to_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $s->settledBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">No settlements yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $settlements->links() }}
</div>