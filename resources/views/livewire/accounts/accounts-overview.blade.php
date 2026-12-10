<div>
    <div class="flex-wrap gap-3 mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Accounts Overview</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Current balances across Cash, Bank, Card, and Koko.</p>
        </div>
        @can('transfer accounts')
            <a href="{{ route('accounts.transfer') }}" class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">
                Transfer Between Accounts
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($accounts as $account)
            @php
                $balance = $account->current_balance;
                $isZero = $balance == 0;
                $isNegative = $balance < 0;

                $balanceColor = $isZero
                    ? 'text-gray-500 dark:text-gray-400'
                    : ($isNegative ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400');

                $iconBg = $isZero
                    ? 'bg-gray-100 dark:bg-gray-700'
                    : ($isNegative ? 'bg-red-100 dark:bg-red-900/40' : 'bg-green-100 dark:bg-green-900/40');

                $iconColor = $isZero
                    ? 'text-gray-400 dark:text-gray-500'
                    : ($isNegative ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400');

                $icons = [
                    'cash' => 'M12 8c-2.21 0-4 1.343-4 3s1.79 3 4 3 4 1.343 4 3-1.79 3-4 3m0-12c1.61 0 3.02.804 3.62 2M12 8V6m0 12v-2m0-14a10 10 0 100 20 10 10 0 000-20z',
                    'bank' => 'M3 21h18M4 21V9l8-6 8 6v12M9 21V12h6v9',
                    'card' => 'M3 7h18a1 1 0 011 1v9a1 1 0 01-1 1H3a1 1 0 01-1-1V8a1 1 0 011-1zM2 11h20',
                    'koko' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM5 9V5a2 2 0 012-2h10a2 2 0 012 2v4M5 9h14v10a2 2 0 01-2 2H7a2 2 0 01-2-2V9z',
                ];
                $iconPath = $icons[$account->type] ?? $icons['cash'];
            @endphp

            <a href="{{ route('accounts.history', $account) }}"
                class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:border-brand-blue transition">
                <div class="flex items-center gap-3 mb-2">
                    <div class="{{ $iconBg }} {{ $iconColor }} rounded-lg p-2 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                        </svg>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $account->name }}</p>
                </div>
                <p class="text-2xl font-semibold {{ $balanceColor }}">
                    {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($balance, 2) }}
                </p>

                @if (in_array($account->type, ['card', 'koko']))
                    <p class="text-xs text-amber-600 dark:text-amber-400 mt-2">
                        Unsettled: {{ number_format($account->unsettled_amount, 2) }}
                    </p>
                @endif

                <p class="text-xs text-brand-blue mt-3">View history →</p>
            </a>
        @endforeach
    </div>
    <div class="mt-8">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-3">All Transactions</h2>

        <div class="flex flex-wrap gap-3 mb-4">
            <input type="date" wire:model.live="fromDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <input type="date" wire:model.live="toDate"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <select wire:model.live="accountFilter"
                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                <option value="">All Accounts</option>
                @foreach ($accounts as $acc)
                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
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
                        <tr wire:key="all-txn-{{ $t->id }}">
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $t->created_at->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $t->account->name ?? '—' }}</td>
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
                            <td colspan="6" class="px-4 py-8 text-center text-gray-400">No transactions found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $transactions->links() }}
        </div>
    </div>
</div>