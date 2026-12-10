<div>
    <a href="{{ route('pos.sales.show', $sale->id) }}" class="text-sm text-brand-blue hover:underline mb-1 inline-block">← Back to Sale</a>
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-6">Initiate Return — {{ $sale->invoice_no }}</h1>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 mb-6">
        <div class="overflow-x-auto print:overflow-visible">
            <table class="max-sm:whitespace-nowrap w-full text-sm mb-4">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-2 font-medium">Item</th>
                        <th class="px-3 py-2 font-medium text-right">Sold Qty</th>
                        <th class="px-3 py-2 font-medium text-right">Already Returned</th>
                        <th class="px-3 py-2 font-medium text-right w-32">Return Qty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($sale->items as $line)
                        @php $maxReturnable = $line->quantity - ($alreadyReturned[$line->id] ?? 0); @endphp
                        <tr>
                            <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ $line->item->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-right">{{ $line->quantity }}</td>
                            <td class="px-3 py-2 text-right text-gray-500 dark:text-gray-400">{{ $alreadyReturned[$line->id] ?? 0 }}</td>
                            <td class="px-3 py-2 text-right">
                                <input type="number" min="0" max="{{ $maxReturnable }}" wire:model.live="returnQty.{{ $line->id }}"
                                    {{ $maxReturnable <= 0 ? 'disabled' : '' }}
                                    class="w-20 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm text-right disabled:opacity-40">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @error('returnQty') <p class="text-red-500 text-sm mb-3">{{ $message }}</p> @enderror

        <div class="flex justify-end mb-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Estimated Refund: <span class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->refundPreview, 2) }}</span></p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reason</label>
            <textarea wire:model="reason" rows="3"
                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none"
                placeholder="e.g. Customer changed mind, defective item..."></textarea>
            @error('reason') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('pos.sales.show', $sale->id) }}" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Cancel</a>
        <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
            class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm disabled:opacity-50">
            <span wire:loading.remove wire:target="submit">Submit for Approval</span>
            <span wire:loading wire:target="submit">Submitting...</span>
        </button>
    </div>
</div>