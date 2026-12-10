<div
    x-data="{
        payOpen: false,
        amount: '',
        accountId: '',
        note: '',
        submitting: false,
        outstandingInvoices: @js($outstandingInvoices),
        allocations: {},
        openPay() {
            $wire.clearErrors();
            this.amount = '';
            this.accountId = '';
            this.note = '';
            this.allocations = {};
            this.outstandingInvoices.forEach(inv => { this.allocations[inv.id] = ''; });
            this.payOpen = true;
            this.submitting = false;
        },
        closePay() {
            $wire.clearErrors();
            this.payOpen = false;
            this.submitting = false;
        },
        fillOldestFirst() {
            let left = parseFloat(this.amount) || 0;
            this.outstandingInvoices.forEach(inv => {
                if (left <= 0) {
                    this.allocations[inv.id] = '';
                    return;
                }
                const applied = Math.min(left, inv.remaining);
                this.allocations[inv.id] = applied > 0 ? applied.toFixed(2) : '';
                left -= applied;
            });
        },
        allocatedTotal() {
            return Object.values(this.allocations).reduce((sum, v) => sum + (parseFloat(v) || 0), 0);
        },
        submitPay() {
            if (this.submitting) return;
            this.submitting = true;
            const amt = parseFloat(this.amount);
            const allocationsPayload = Object.entries(this.allocations)
                .map(([saleId, a]) => ({ sale_id: parseInt(saleId), amount: parseFloat(a) || 0 }))
                .filter(a => a.amount > 0);
            $wire.recordPayment(isNaN(amt) ? null : amt, this.accountId ? parseInt(this.accountId) : null, this.note, allocationsPayload)
                .finally(() => { this.submitting = false; });
        }
    }"
    @payment-saved.window="closePay()"
>
    <a href="{{ route('customers.index') }}" class="text-sm text-brand-blue hover:underline mb-1 inline-block">← Back to Customers</a>

    <div class="flex-wrap gap-3 flex items-start justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $customer->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $customer->phone ?: '—' }}</p>
            @if ($customer->address)
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ $customer->address }}</p>
            @endif
        </div>
        <div class="flex gap-3 flex-wrap">
            <a href="{{ route('customers.statement', $customer) }}" target="_blank" class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                Print Statement
            </a>
            @can('record customer payment')
                <button type="button" @click="openPay()" class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">
                    Record Payment
                </button>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Dues Balance</p>
            <p class="text-2xl font-semibold {{ $customer->dues_balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                {{ number_format($customer->dues_balance, 2) }}
            </p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Status</p>
            <p class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $customer->is_active ? 'Active' : 'Inactive' }}</p>
        </div>
    </div>

    @if ($customer->note)
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4 mb-6">
            <p class="text-xs font-medium text-amber-700 dark:text-amber-400 mb-1">Internal Note</p>
            <p class="text-sm text-amber-900 dark:text-amber-200">{{ $customer->note }}</p>
        </div>
    @endif

    <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Ledger History</h2>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium text-right">Amount</th>
                    <th class="px-4 py-3 font-medium text-right">Balance After</th>
                    <th class="px-4 py-3 font-medium">Note</th>
                    <th class="px-4 py-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($ledgerEntries as $entry)
                    <tr wire:key="ledger-{{ $entry->id }}">
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $entry->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center text-xs font-medium px-2 py-1 rounded-full {{ $entry->entry_type === 'debit' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' : 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' }}">
                                {{ $entry->entry_type === 'debit' ? 'Owed' : 'Paid' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right {{ $entry->entry_type === 'debit' ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }} font-medium">
                            {{ $entry->entry_type === 'debit' ? '+' : '−' }}{{ number_format($entry->amount, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($entry->balance_after, 2) }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $entry->note ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $entry->createdBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No ledger entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mb-6">{{ $ledgerEntries->links() }}</div>

    <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Purchase History</h2>
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-6">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Invoice</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium text-right">Total</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($purchases as $sale)
                    <tr wire:key="purchase-{{ $sale->id }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('pos.sales.show', $sale) }}" class="text-brand-blue hover:underline">{{ $sale->invoice_no }}</a>
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $sale->sale_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($sale->total_amount, 2) }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No purchases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-show="payOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="closePay()"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Record Payment — {{ $customer->name }}</h2>
                <button type="button" @click="closePay()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <form @submit.prevent="submitPay()" class="px-6 py-5 space-y-5">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Current dues: <span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($customer->dues_balance, 2) }}</span>
                </p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount</label>
                    <input type="number" step="0.01" min="0.01" x-model="amount" autofocus
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="0.00">
                    @error('amount') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div x-show="outstandingInvoices.length > 0">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Apply to invoices</label>
                        <button type="button" @click="fillOldestFirst()" class="text-xs text-brand-blue hover:underline">Fill oldest-first</button>
                    </div>
                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-100 dark:divide-gray-700 max-h-40 overflow-y-auto">
                        <template x-for="inv in outstandingInvoices" :key="inv.id">
                            <div class="flex items-center justify-between px-3 py-2 text-sm">
                                <div>
                                    <span class="text-gray-900 dark:text-gray-100 font-medium" x-text="inv.invoice_no"></span>
                                    <span class="text-gray-400 text-xs block">Owing <span x-text="inv.remaining.toFixed(2)"></span></span>
                                </div>
                                <input type="number" step="0.01" min="0" :max="inv.remaining"
                                    x-model="allocations[inv.id]"
                                    class="w-24 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm text-right"
                                    placeholder="0.00">
                            </div>
                        </template>
                    </div>
                    <p class="text-xs mt-1.5" :class="Math.abs(allocatedTotal() - (parseFloat(amount) || 0)) < 0.01 ? 'text-gray-400' : 'text-amber-600 dark:text-amber-400'">
                        Allocated: <span x-text="allocatedTotal().toFixed(2)"></span> of <span x-text="(parseFloat(amount) || 0).toFixed(2)"></span>
                    </p>
                    @error('allocations') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div x-show="outstandingInvoices.length === 0" class="text-xs text-amber-600 dark:text-amber-400">
                    No outstanding invoices found to allocate this payment against.
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Account</label>
                    <select x-model="accountId" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition">
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }} ({{ number_format($account->current_balance, 2) }})</option>
                        @endforeach
                    </select>
                    @error('account_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Note <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea x-model="note" rows="2"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none"
                        placeholder="e.g. Cash payment"></textarea>
                    @error('note') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700 -mx-6 px-6 pb-1">
                    <button type="button" @click="closePay()" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                    <button type="submit" :disabled="submitting" :class="submitting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition">
                        <span x-show="!submitting">Save</span>
                        <span x-show="submitting">Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>