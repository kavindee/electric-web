<div x-data @day-end-completed.window="window.open($event.detail.url, '_blank')">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-6">Day-End Reconciliation</h1>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 max-w-lg">
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Business Date</label>
            <input type="date" wire:model.live="businessDate" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        </div>

        @if ($alreadyClosed)
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4 text-sm text-amber-800 dark:text-amber-300">
                Day-end has already been completed for this date. Check Day-End History for the record.
                @error('actualCash') <p class="text-red-600 mt-2">{{ $message }}</p> @enderror
                @if ($closedRecord)
                    <a href="{{ route('pos.dayend.slip', $closedRecord) }}" target="_blank" class="mt-3 inline-block px-4 py-2 bg-brand-blue text-white font-medium rounded-lg hover:bg-brand-blue/90">Print day-end slip</a>
                @endif
            </div>
        @else
            <div class="space-y-1 text-sm mb-5 pb-5 border-b border-gray-100 dark:border-gray-700">
                <div class="flex justify-between text-gray-500 dark:text-gray-400">
                    <span>Opening Float</span><span>{{ number_format($openingFloat, 2) }}</span>
                </div>
                @foreach ($this->drawer['lines'] as $label => $amount)
                    <div class="flex justify-between text-gray-500 dark:text-gray-400">
                        <span>{{ $label }}</span><span>{{ $amount < 0 ? '−' : '+' }} {{ number_format(abs($amount), 2) }}</span>
                    </div>
                @endforeach
                <div class="flex justify-between font-medium text-gray-900 dark:text-gray-100 pt-1">
                    <span>Expected Cash</span><span>{{ number_format($this->expectedCash, 2) }}</span>
                </div>
                <p class="text-xs text-gray-400 pt-1">Opening float + all cash in − all cash out since the last day-end.</p>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Actual Counted Cash</label>
                <input type="number" step="0.01" min="0" wire:model="actualCash" autofocus
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"
                    placeholder="0.00">
                @error('actualCash') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Note <span class="text-gray-400 font-normal">(optional)</span></label>
                <textarea wire:model="note" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none resize-none"></textarea>
            </div>

            <button type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                class="w-full py-3 bg-brand-blue text-white font-semibold rounded-lg hover:bg-brand-blue/90 disabled:opacity-50">
                <span wire:loading.remove wire:target="submit">Complete Day-End</span>
                <span wire:loading wire:target="submit">Submitting...</span>
            </button>
        @endif
    </div>
</div>