<div x-data="{ approvingId: null, refundMethod: 'original_method', refundAccountId: '', rejectingId: null, submitting: false }">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-6">Returns Approval Queue</h1>

    @error('approve') <p class="text-red-500 text-sm mb-4">{{ $message }}</p> @enderror

    <div class="space-y-4">
        @forelse ($pendingReturns as $return)
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5" wire:key="return-{{ $return->id }}">
                <div class="flex justify-between items-start mb-3">
                    <div>
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $return->return_no }} <span class="text-gray-400 font-normal text-sm">for {{ $return->sale->invoice_no }}</span></p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Customer: {{ $return->sale->customer->name ?? 'Walk-in' }} · Requested by {{ $return->requestedBy->name ?? '—' }}
                        </p>
                    </div>
                    <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($return->total_refund_amount, 2) }}</p>
                </div>

                <p class="text-sm text-gray-600 dark:text-gray-300 mb-3"><span class="font-medium">Reason:</span> {{ $return->reason }}</p>

                <div class="overflow-x-auto print:overflow-visible">
                    <table class="max-sm:whitespace-nowrap w-full text-sm mb-4">
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($return->items as $ri)
                                <tr>
                                    <td class="py-1.5 text-gray-700 dark:text-gray-300">{{ $ri->saleItem->item->name ?? '—' }}</td>
                                    <td class="py-1.5 text-right text-gray-500 dark:text-gray-400">Qty: {{ $ri->quantity_returned }}</td>
                                    <td class="py-1.5 text-right text-gray-500 dark:text-gray-400">{{ number_format($ri->refund_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center gap-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="approvingId = approvingId === {{ $return->id }} ? null : {{ $return->id }}; refundMethod = '{{ $return->sale->customer_id ? 'customer_credit' : 'original_method' }}'"
                        class="px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">
                        Approve
                    </button>
                    <button type="button" @click="rejectingId = {{ $return->id }}"
                        class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                        Reject
                    </button>
                </div>

                <div x-show="approvingId === {{ $return->id }}" x-cloak class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 -mx-5 -mb-5 px-5 pb-5 rounded-b-xl">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Refund Method</label>
                    <select x-model="refundMethod" class="w-full max-w-xs rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm mb-3">
                        <option value="original_method">Original Payment Method</option>
                        <option value="cash">Cash</option>
                        @if ($return->sale->customer_id)
                            <option value="customer_credit">Credit to Customer Account</option>
                        @endif
                    </select>

                    <template x-if="refundMethod !== 'customer_credit'">
                        <div class="mb-3">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Refund From Account</label>
                            <select x-model="refundAccountId" class="w-full max-w-xs rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm">
                                <option value="">Select account</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </template>

                    <button type="button" :disabled="submitting"
                        @click="if (submitting) return; submitting = true; $wire.approve({{ $return->id }}, refundMethod, refundAccountId || null).then(() => { approvingId = null; submitting = false; })"
                        :class="submitting ? 'opacity-50 cursor-not-allowed' : ''"
                        class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700">
                        <span x-text="submitting ? 'Approving...' : 'Confirm Approval'"></span>
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-8 text-center text-gray-400">
                No returns pending approval.
            </div>
        @endforelse
    </div>

        <div x-show="rejectingId !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="rejectingId = null"></div>
            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden p-6" @click.stop>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Reject this return?</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-5">This return will be marked as rejected and no stock or refund changes will be made.</p>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="rejectingId = null" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="button" :disabled="submitting"
                        @click="if (submitting) return; submitting = true; $wire.reject(rejectingId).then(() => { rejectingId = null; submitting = false; })"
                        :class="submitting ? 'opacity-50 cursor-not-allowed' : ''"
                        class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 shadow-sm transition">
                        <span x-text="submitting ? 'Rejecting...' : 'Confirm Reject'"></span>
                    </button>
                </div>
            </div>
        </div>

    <div class="mt-4">{{ $pendingReturns->links() }}</div>
</div>