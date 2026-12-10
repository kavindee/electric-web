<div>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Settle to Bank</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Move unsettled Card or Koko transactions into Bank.</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 max-w-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Account</label>
                <select wire:model.live="account_id"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                    <option value="">Select…</option>
                    @foreach ($settleableAccounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                    @endforeach
                </select>
                @error('account_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">From</label>
                <input type="date" wire:model.live="fromDate"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                @error('fromDate') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">To</label>
                <input type="date" wire:model.live="toDate"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                @error('toDate') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($account_id && $fromDate && $toDate)
            <div class="mb-5 border border-gray-100 dark:border-gray-700 rounded-lg overflow-x-auto">
                <table class="max-sm:whitespace-nowrap w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-2 font-medium">Date</th>
                            <th class="px-4 py-2 font-medium">Direction</th>
                            <th class="px-4 py-2 font-medium text-right">Amount</th>
                            <th class="px-4 py-2 font-medium">Source</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($this->previewTransactions as $t)
                            <tr>
                                <td class="px-4 py-2 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $t->created_at->format('d M Y') }}</td>
                                <td class="px-4 py-2 {{ $t->direction === 'in' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">{{ ucfirst($t->direction) }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($t->amount, 2) }}</td>
                                <td class="px-4 py-2 text-gray-500 dark:text-gray-400">{{ $t->description ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-gray-400">No unsettled transactions in this range.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex justify-between items-center mb-5 px-1">
                <span class="text-sm text-gray-500 dark:text-gray-400">Total to settle</span>
                <span class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->previewTotal, 2) }}</span>
            </div>
        @endif

        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Note <span class="text-gray-400 font-normal">(optional)</span></label>
            <textarea wire:model="note" rows="2"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none"></textarea>
        </div>

        <button type="button" wire:click="confirm" wire:loading.attr="disabled" wire:target="confirm"
            class="w-full py-3 bg-brand-blue text-white font-semibold rounded-lg hover:bg-brand-blue/90 disabled:opacity-50">
            <span wire:loading.remove wire:target="confirm">Confirm Settlement</span>
            <span wire:loading wire:target="confirm">Settling...</span>
        </button>
    </div>
</div>