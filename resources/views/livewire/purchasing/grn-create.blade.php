<div
    x-data="{
        itemDropdownOpen: false,
        quickOpen: false,
        quickSaving: false,
        quick: { barcode: '', name: '', item_category_id: '', unit_id: '', cost_price: '', selling_price: '' },
        openQuick() {
            $wire.clearErrors();
            this.quick = { barcode: '', name: this.itemSearchLocal, item_category_id: '', unit_id: '', cost_price: '', selling_price: '' };
            this.itemDropdownOpen = false;
            this.quickOpen = true;
            this.$nextTick(() => (this.$refs.quickBarcode || this.$refs.quickName).focus());
        },
        async saveQuick() {
            if (this.quickSaving) return;
            this.quickSaving = true;
            const item = await $wire.quickAddItem(this.quick).finally(() => this.quickSaving = false);
            if (!item?.id) return;
            this.allItems.push(item);
            this.quickOpen = false;
            this.selectItem(item);
        },
        itemSearchLocal: '',
        allItems: @js($items->map(fn($i) => ['id' => $i->id, 'name' => $i->name, 'barcode' => $i->barcode])),
        get filteredItems() {
            if (!this.itemSearchLocal) return this.allItems;
            const q = this.itemSearchLocal.toLowerCase();
            return this.allItems.filter(i =>
                i.name.toLowerCase().includes(q) || (i.barcode || '').toLowerCase().includes(q)
            );
        },
        selectItem(item) {
            $wire.addItem(item.id);
            this.itemSearchLocal = '';
            this.itemDropdownOpen = false;
        },
        supplierSearch: '',
        supplierDropdownOpen: false,
        allSuppliers: @js($suppliers->map(fn($s) => ['id' => $s->id, 'name' => $s->name])),
        get filteredSuppliers() {
            if (!this.supplierSearch) return this.allSuppliers;
            const q = this.supplierSearch.toLowerCase();
            return this.allSuppliers.filter(s => s.name.toLowerCase().includes(q));
        },
        selectSupplier(supplier) {
            $wire.set('supplierId', supplier.id);
            this.supplierSearch = supplier.name;
            this.supplierDropdownOpen = false;
        }
    }"
    @item-added.window="$refs.itemSearch.focus()"
>
    <a href="{{ route('purchasing.grn.index') }}" class="text-sm text-brand-blue hover:underline mb-1 inline-block">← Back to GRN List</a>
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-6">New Goods Received Note</h1>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 sm:p-6 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            {{-- Supplier combobox --}}
            <div class="relative" @click.outside="supplierDropdownOpen = false">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Supplier</label>
                <input
                    type="text"
                    x-model="supplierSearch"
                    @focus="supplierDropdownOpen = true; supplierSearch = ''"
                    placeholder="Select supplier"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                    autocomplete="off"
                >
                <div
                    x-show="supplierDropdownOpen"
                    x-cloak
                    class="absolute z-10 mt-1 w-full max-h-48 overflow-y-auto bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg"
                >
                    <template x-if="filteredSuppliers.length === 0">
                        <div class="px-3.5 py-2.5 text-sm text-gray-400">No matches.</div>
                    </template>
                    <template x-for="supplier in filteredSuppliers" :key="supplier.id">
                        <button
                            type="button"
                            @click="selectSupplier(supplier)"
                            class="w-full text-left px-3.5 py-2.5 text-sm hover:bg-brand-blue/10 dark:hover:bg-brand-blue/20 transition"
                            :class="$wire.supplierId == supplier.id ? 'bg-brand-blue/5 text-brand-blue font-medium' : 'text-gray-700 dark:text-gray-200'"
                            x-text="supplier.name"
                        ></button>
                    </template>
                </div>
                @error('supplier_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Received Date</label>
                <input type="date" wire:model="receivedDate" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                @error('received_date') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Payment Status</label>
                <select wire:model.live="paymentStatus" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                    <option value="paid">Paid in Full</option>
                    <option value="credit">Credit</option>
                    <option value="partial">Partial</option>
                </select>
            </div>
        </div>

        @if ($paymentStatus !== 'credit')
            <div class="mt-4 sm:max-w-xs">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Paid From</label>
                <select wire:model="accountId" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                    <option value="">Select account</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }} ({{ number_format($account->current_balance, 2) }})</option>
                    @endforeach
                </select>
                @error('account_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>
        @endif

        @if ($paymentStatus === 'partial')
            <div class="mt-4 sm:max-w-xs">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount Paid Now</label>
                <input type="number" step="0.01" min="0" wire:model="paidAmount" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none" placeholder="0.00">
                @error('paid_amount') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="mt-4">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Note <span class="text-gray-400 font-normal">(optional)</span></label>
            <input type="text" wire:model="note" class="w-full max-w-md rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 sm:p-6 mb-6">
        <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Items</h2>

        <div class="flex gap-2 mb-4">
        <div class="relative flex-1 max-w-md" @click.outside="itemDropdownOpen = false">
            <input
                type="text"
                x-ref="itemSearch"
                x-model="itemSearchLocal"
                @focus="itemDropdownOpen = true"
                @keydown.enter.prevent="filteredItems.length === 1 ? selectItem(filteredItems[0]) : null"
                placeholder="{{ \App\Models\CompanySettings::barcodesEnabled() ? 'Scan or search barcode/name...' : 'Search by item name...' }}"
                class="w-full max-w-md rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm font-mono focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"
                autofocus
            >
            <div
                x-show="itemDropdownOpen"
                x-cloak
                class="absolute z-10 mt-1 w-full max-w-md max-h-64 overflow-y-auto bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg"
            >
                <template x-if="filteredItems.length === 0">
                    <div class="px-4 py-2.5 text-sm text-gray-400">No matches.</div>
                </template>
                <template x-for="item in filteredItems" :key="item.id">
                    <button
                        type="button"
                        @click="selectItem(item)"
                        class="w-full text-left px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 flex justify-between items-center"
                    >
                        <span x-text="item.name"></span>
                        @barcodes<span class="font-mono text-xs text-gray-400" x-text="item.barcode"></span>@endbarcodes
                    </button>
                </template>
            </div>
        </div>
        @can('create items')
            <button type="button" @click="openQuick()" class="px-4 py-2.5 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 whitespace-nowrap">+ Quick Add Item</button>
        @endcan
        </div>
        @error('lines') <p class="text-red-500 text-xs mb-3">{{ $message }}</p> @enderror

        {{-- Below sm each line is shown as a card; from sm up it is a normal table. --}}
        <div class="sm:overflow-x-auto print:overflow-visible">
            <table class="w-full text-sm max-sm:block">
                <thead class="max-sm:hidden bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-2 font-medium">Item</th>
                        <th class="px-3 py-2 font-medium w-28">Qty</th>
                        <th class="px-3 py-2 font-medium w-32">Cost Price</th>
                        <th class="px-3 py-2 font-medium text-right w-32">Line Total</th>
                        <th class="px-3 py-2 w-10"></th>
                    </tr>
                </thead>
                <tbody class="max-sm:block divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($lines as $itemId => $line)
                        <tr wire:key="line-{{ $itemId }}" class="max-sm:relative max-sm:grid max-sm:grid-cols-2 max-sm:gap-3 max-sm:py-3">
                            <td class="px-3 py-2 text-gray-900 dark:text-gray-100 max-sm:col-span-2 max-sm:p-0 max-sm:pr-10 max-sm:font-medium">
                                {{ $line['name'] }}
                                @barcodes<span class="block text-xs font-mono text-gray-400">{{ $line['barcode'] }}</span>@endbarcodes
                            </td>
                            <td class="px-3 py-2 max-sm:p-0">
                                <span class="sm:hidden block text-xs text-gray-500 dark:text-gray-400 mb-1">Qty</span>
                                <input type="number" min="1" wire:model.blur="lines.{{ $itemId }}.quantity" class="max-sm:w-full w-20 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                            </td>
                            <td class="px-3 py-2 max-sm:p-0">
                                <span class="sm:hidden block text-xs text-gray-500 dark:text-gray-400 mb-1">Cost Price</span>
                                <input type="number" step="0.01" min="0" wire:model.blur="lines.{{ $itemId }}.cost_price" class="max-sm:w-full w-24 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                            </td>
                            <td class="px-3 py-2 text-right text-gray-900 dark:text-gray-100 max-sm:col-span-2 max-sm:flex max-sm:justify-between max-sm:p-0">
                                <span class="sm:hidden text-gray-500 dark:text-gray-400">Line Total</span>
                                <span>{{ number_format($line['quantity'] * $line['cost_price'], 2) }}</span>
                            </td>
                            <td class="px-3 py-2 max-sm:absolute max-sm:right-0 max-sm:top-1 max-sm:p-0">
                                <button type="button" wire:click="removeLine({{ $itemId }})" aria-label="Remove item" class="text-gray-400 hover:text-red-600 max-sm:px-3 max-sm:py-1 max-sm:text-2xl">×</button>
                            </td>
                        </tr>
                    @empty
                        <tr class="max-sm:block"><td colspan="5" class="max-sm:block px-3 py-6 text-center text-gray-400">No items added yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex justify-end mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
            <div class="text-right">
                <p class="text-xs text-gray-500 dark:text-gray-400">Grand Total</p>
                <p class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ number_format($this->grandTotal, 2) }}</p>
            </div>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('purchasing.grn.index') }}" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Cancel</a>
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            wire:target="save"
            class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm disabled:opacity-50"
        >
            <span wire:loading.remove wire:target="save">Save GRN</span>
            <span wire:loading wire:target="save">Saving...</span>
        </button>
    </div>
    @can('create items')
        <div x-show="quickOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4" @keydown.escape.window="quickOpen = false">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="quickOpen = false"></div>
            <form @submit.prevent="saveQuick()" class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md max-h-[92vh] overflow-y-auto p-6 space-y-4">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Quick Add Item</h2>
                <p class="text-xs text-gray-400 -mt-2">Stock starts at 0. This GRN adds it when you save.</p>

                @barcodes
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Barcode</label>
                    <input type="text" x-ref="quickBarcode" x-model="quick.barcode" @keydown.enter.prevent="$refs.quickName.focus()" autocomplete="off" placeholder="Scan or type barcode" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm font-mono">
                    @error('barcode') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>
                @endbarcodes

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name</label>
                    <input type="text" x-ref="quickName" x-model="quick.name" autocomplete="off" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm">
                    @error('name') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Category</label>
                        <select x-model="quick.item_category_id" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3 py-2.5 text-sm">
                            <option value="">Select category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('item_category_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Unit</label>
                        <select x-model="quick.unit_id" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3 py-2.5 text-sm">
                            <option value="">Select unit</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->short_code }})</option>
                            @endforeach
                        </select>
                        @error('unit_id') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Cost Price</label>
                        <input type="number" step="0.01" min="0" x-model="quick.cost_price" placeholder="0.00" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm">
                        @error('cost_price') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Selling Price</label>
                        <input type="number" step="0.01" min="0" x-model="quick.selling_price" placeholder="0.00" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm">
                        @error('selling_price') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="quickOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Cancel</button>
                    <button type="submit" :disabled="quickSaving" :class="quickSaving ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">Save &amp; Add to GRN</button>
                </div>
            </form>
        </div>
    @endcan
</div>