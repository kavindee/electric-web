<div x-data="{
    editId: null,
    data: null,
    actual: '',
    note: '',
    recalculate: false,
    saving: false,
    async edit(id) {
        this.editId = id;
        this.data = null;
        this.recalculate = false;
        const data = await $wire.editData(id);
        if (this.editId !== id) return;
        this.data = data;
        this.actual = data.actual;
        this.note = data.note;
    },
    async save() {
        this.saving = true;
        const ok = await $wire.update(this.editId, this.actual, this.note, this.recalculate).finally(() => this.saving = false);
        if (ok) this.editId = null;
    },
    get expected() { return this.recalculate ? this.data.recalculated : this.data.expected; },
    money(n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
}">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-6">Day-End History</h1>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Cashier</th>
                    <th class="px-4 py-3 font-medium text-right">Opening</th>
                    <th class="px-4 py-3 font-medium text-right">Expected</th>
                    <th class="px-4 py-3 font-medium text-right">Actual</th>
                    <th class="px-4 py-3 font-medium text-right">Variance</th>
                    <th class="px-4 py-3 font-medium">Note</th>
                    <th class="px-4 py-3 font-medium text-right">Slip</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($records as $record)
                    <tr wire:key="dayend-{{ $record->id }}">
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $record->business_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $record->cashier->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ number_format($record->opening_float, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ number_format($record->expected_cash, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($record->actual_counted_cash, 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium {{ $record->variance != 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                            {{ $record->variance > 0 ? '+' : '' }}{{ number_format($record->variance, 2) }}
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $record->note ?: '—' }}</td>
                        <td class="px-4 py-3 text-right"><span class="inline-flex gap-4">
                            @if ($record->business_date->format('Y-m-d') === $editableDate)
                                <button type="button" @click="edit({{ $record->id }})" class="text-brand-blue hover:underline font-medium">Edit</button>
                            @endif
                            <a href="{{ route('pos.dayend.slip', $record) }}" target="_blank" class="text-brand-blue hover:underline font-medium">Print</a>
                        </span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No day-end records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $records->links() }}</div>

    <div x-show="editId !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="editId = null"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6">
            <p x-show="!data" class="text-sm text-gray-500 dark:text-gray-400">Loading...</p>
            <template x-if="data">
                <div class="text-sm">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Edit Day-End — <span x-text="data.date"></span></h2>

                    <label class="flex items-start gap-2 mb-3 text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" x-model="recalculate" class="mt-0.5 rounded border-gray-300 text-brand-blue focus:ring-brand-blue">
                        <span>Recalculate to include sales and payments made after closing</span>
                    </label>

                    <div x-show="recalculate" class="mb-3 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2 space-y-1 text-gray-500 dark:text-gray-400">
                        <div class="flex justify-between"><span>Opening float</span><span x-text="money(data.opening)"></span></div>
                        <template x-for="line in data.lines" :key="line.label">
                            <div class="flex justify-between"><span x-text="line.label"></span><span x-text="(line.amount < 0 ? '−' : '+') + ' ' + money(Math.abs(line.amount))"></span></div>
                        </template>
                    </div>

                    <div class="flex justify-between font-medium text-gray-900 dark:text-gray-100 mb-4">
                        <span>Expected cash</span>
                        <span>
                            <span x-show="recalculate && data.recalculated !== data.expected" class="text-gray-400 font-normal" x-text="money(data.expected) + ' → '"></span>
                            <span x-text="money(expected)"></span>
                        </span>
                    </div>

                    <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1.5">Actual counted cash</label>
                    <input type="number" step="0.01" min="0" x-model="actual" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm">
                    @error('actual_cash') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    <p class="text-xs mt-1.5 text-gray-500 dark:text-gray-400">Difference: <span x-text="money(actual - expected)"></span></p>

                    <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1.5 mt-3">Note</label>
                    <textarea rows="2" x-model="note" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm resize-none"></textarea>

                    <div class="flex justify-end gap-3 mt-5">
                        <button type="button" @click="editId = null" class="px-4 py-2.5 font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Cancel</button>
                        <button type="button" @click="save()" :disabled="saving" class="px-5 py-2.5 bg-brand-blue text-white font-medium rounded-lg hover:bg-brand-blue/90 disabled:opacity-50">Save</button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>