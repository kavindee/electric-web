<div
    x-data="{ open: false }"
    @expense-saved.window="open = false"
>
    <div class="flex-wrap gap-3 flex items-start justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Expenses</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Rent, utilities, wages, and other shop costs.</p>
        </div>
        @can('create expenses')
            <button type="button" @click="$wire.resetForm(); open = true"
                class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">
                Add Expense
            </button>
        @endcan
    </div>

    <div class="flex flex-wrap gap-3 mb-4">
        <select wire:model.live="filterCategoryId"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>
        <input type="date" wire:model.live="fromDate"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        <input type="date" wire:model.live="toDate"
            class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm px-3 py-2 focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Category</th>
                    <th class="px-4 py-3 font-medium">Account</th>
                    <th class="px-4 py-3 font-medium text-right">Amount</th>
                    <th class="px-4 py-3 font-medium">Description</th>
                    <th class="px-4 py-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($expenses as $expense)
                    <tr wire:key="expense-{{ $expense->id }}">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $expense->expense_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $expense->category->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $expense->account->name }}</td>
                        <td class="px-4 py-3 text-right text-red-600 dark:text-red-400 font-medium">−{{ number_format($expense->amount, 2) }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $expense->description ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $expense->createdBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">No expenses recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $expenses->links() }}

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="open = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Add Expense</h2>
                <button type="button" @click="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <form wire:submit="save" class="px-6 py-5 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Category</label>
                    <select wire:model="expense_category_id"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                        <option value="">Select category…</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('expense_category_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Account (money out of)</label>
                    <select wire:model="account_id"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                        <option value="">Select account…</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    @error('account_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount</label>
                    <input type="number" step="0.01" min="0.01" wire:model="amount" autofocus
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="0.00">
                    @error('amount') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Date</label>
                    <input type="date" wire:model="expense_date"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                    @error('expense_date') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea wire:model="description" rows="2"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none"
                        placeholder="e.g. August electricity bill"></textarea>
                    @error('description') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700 -mx-6 px-6 pb-1">
                    <button type="button" @click="open = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                        class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition disabled:opacity-50">
                        <span wire:loading.remove wire:target="save">Save</span>
                        <span wire:loading wire:target="save">Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>