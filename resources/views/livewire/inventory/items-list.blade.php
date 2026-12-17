<div
    x-data="{
        open: false,
        editingId: null,
        importOpen: false,
        importResultsOpen: false,
        form: { barcode: '', name: '', item_category_id: '', unit_id: '', cost_price: '', selling_price: '', discount_price: '', reorder_level: 0 },
        categorySearch: '',
        categoryDropdownOpen: false,
        unitSearch: '',
        unitDropdownOpen: false,
        addingCategory: false,
        newCategoryName: '',
        addingUnit: false,
        newUnitName: '',
        newUnitCode: '',
        saving: false,
        cleared: {},
        barcodeTakenBy: null,
        async checkBarcode() {
            const barcode = String(this.form.barcode || '').trim();
            if (!barcode) return this.barcodeTakenBy = null;
            const owner = await $wire.barcodeOwner(barcode, this.editingId);
            // Ignore a late answer if the box has changed since.
            if (String(this.form.barcode || '').trim() === barcode) this.barcodeTakenBy = owner;
        },
        scanned() {
            // Scanners press Enter after the digits: move on to Name instead of saving.
            this.$refs.nameInput.focus();
            this.checkBarcode();
        },
        startCategory() {
            $wire.clearErrors();
            this.newCategoryName = this.categorySearch === this.selectedCategoryName ? '' : this.categorySearch;
            this.categoryDropdownOpen = false;
            this.addingCategory = true;
            this.$nextTick(() => this.$refs.newCategoryInput.focus());
        },
        async addCategory() {
            if (this.saving) return;
            this.saving = true;
            const category = await $wire.quickAddCategory(this.newCategoryName).finally(() => this.saving = false);
            if (!category?.id) return;
            this.allCategories.push(category);
            this.selectCategory(category);
            this.addingCategory = false;
        },
        startUnit() {
            $wire.clearErrors();
            this.newUnitName = this.selectedUnitName && this.unitSearch === this.selectedUnitName ? '' : this.unitSearch;
            this.newUnitCode = '';
            this.unitDropdownOpen = false;
            this.addingUnit = true;
            this.$nextTick(() => this.$refs.newUnitInput.focus());
        },
        async addUnit() {
            if (this.saving) return;
            this.saving = true;
            const unit = await $wire.quickAddUnit(this.newUnitName, this.newUnitCode).finally(() => this.saving = false);
            if (!unit?.id) return;
            this.allUnits.push(unit);
            this.selectUnit(unit);
            this.addingUnit = false;
        },
        allCategories: @js($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name])),
        allUnits: @js($units->map(fn($u) => ['id' => $u->id, 'name' => $u->name, 'short_code' => $u->short_code])),
        get filteredCategories() {
            if (!this.categorySearch || this.categorySearch === this.selectedCategoryName) return this.allCategories;
            const q = this.categorySearch.toLowerCase();
            return this.allCategories.filter(c => c.name.toLowerCase().includes(q));
        },
        get filteredUnits() {
            if (!this.unitSearch || this.unitSearch === this.selectedUnitName) return this.allUnits;
            const q = this.unitSearch.toLowerCase();
            return this.allUnits.filter(u => u.name.toLowerCase().includes(q) || u.short_code.toLowerCase().includes(q));
        },
        get selectedCategoryName() {
            const c = this.allCategories.find(c => c.id == this.form.item_category_id);
            return c ? c.name : '';
        },
        get selectedUnitName() {
            const u = this.allUnits.find(u => u.id == this.form.unit_id);
            return u ? `${u.name} (${u.short_code})` : '';
        },
        selectCategory(cat) {
            this.form.item_category_id = cat.id;
            this.cleared.item_category_id = true;
            this.categorySearch = cat.name;
            this.categoryDropdownOpen = false;
        },
        selectUnit(unit) {
            this.form.unit_id = unit.id;
            this.cleared.unit_id = true;
            this.unitSearch = `${unit.name} (${unit.short_code})`;
            this.unitDropdownOpen = false;
        },
        categoryIndex: 0,
        unitIndex: 0,
        scrollToActive(list) {
            this.$nextTick(() => list.querySelector('[data-active=true]')?.scrollIntoView({ block: 'nearest' }));
        },
        moveCategory(step) {
            if (!this.categoryDropdownOpen) return this.categoryDropdownOpen = true;
            const last = this.filteredCategories.length - 1;
            this.categoryIndex = Math.max(0, Math.min(last, this.categoryIndex + step));
            this.scrollToActive(this.$refs.categoryList);
        },
        enterCategory() {
            const match = this.categoryDropdownOpen ? this.filteredCategories[this.categoryIndex] : null;
            if (match) return this.selectCategory(match);
            // Nothing matches what was typed: offer to add it (if allowed).
            if (this.categorySearch && !this.filteredCategories.length && this.$refs.newCategoryInput) this.startCategory();
        },
        tabCategory() {
            const typed = this.categorySearch && this.categorySearch !== this.selectedCategoryName;
            const match = this.filteredCategories[this.categoryIndex];
            if (typed && match) this.selectCategory(match);
            this.closeCategory();
        },
        closeCategory() {
            this.categoryDropdownOpen = false;
            this.categorySearch = this.selectedCategoryName;
        },
        moveUnit(step) {
            if (!this.unitDropdownOpen) return this.unitDropdownOpen = true;
            const last = this.filteredUnits.length - 1;
            this.unitIndex = Math.max(0, Math.min(last, this.unitIndex + step));
            this.scrollToActive(this.$refs.unitList);
        },
        enterUnit() {
            const match = this.unitDropdownOpen ? this.filteredUnits[this.unitIndex] : null;
            if (match) return this.selectUnit(match);
            if (this.unitSearch && !this.filteredUnits.length && this.$refs.newUnitInput) this.startUnit();
        },
        tabUnit() {
            const typed = this.unitSearch && this.unitSearch !== this.selectedUnitName;
            const match = this.filteredUnits[this.unitIndex];
            if (typed && match) this.selectUnit(match);
            this.closeUnit();
        },
        closeUnit() {
            this.unitDropdownOpen = false;
            this.unitSearch = this.selectedUnitName;
        },
        adjustOpen: false,
        adjustItem: null,
        adjustDirection: 'add',
        adjustQuantity: '',
        adjustReason: '',
        confirmingRemove: false,
        openCreate() {
            $wire.clearErrors();
            this.addingCategory = false;
            this.addingUnit = false;
            this.cleared = {};
            this.barcodeTakenBy = null;
            this.editingId = null;
            this.form = { barcode: '', name: '', item_category_id: '', unit_id: '', cost_price: '', selling_price: '', discount_price: '', reorder_level: 0 };
            this.categorySearch = '';
            this.unitSearch = '';
            this.open = true;
            this.$nextTick(() => this.$refs.barcodeInput?.focus());
        },
        openEdit(item) {
            $wire.clearErrors();
            this.addingCategory = false;
            this.addingUnit = false;
            this.cleared = {};
            this.barcodeTakenBy = null;
            this.editingId = item.id;
            this.form = {
                barcode: item.barcode ?? '',
                name: item.name,
                item_category_id: item.item_category_id,
                unit_id: item.unit_id,
                cost_price: item.cost_price,
                selling_price: item.selling_price,
                discount_price: item.discount_price ?? '',
                reorder_level: item.reorder_level,
            };
            const cat = this.allCategories.find(c => c.id == item.item_category_id);
            const unit = this.allUnits.find(u => u.id == item.unit_id);
            this.categorySearch = cat ? cat.name : '';
            this.unitSearch = unit ? `${unit.name} (${unit.short_code})` : '';
            this.open = true;
        },
        submitting: false,
        confirmOpen: false,
        confirmId: null,
        confirmName: '',
        close() {
            $wire.clearErrors();
            this.open = false;
            this.submitting = false;
        },
        submit() {
            if (this.submitting) return;
            this.submitting = true;
            $wire.save(this.form, this.editingId).finally(() => {
                this.submitting = false;
                this.cleared = {};
            });
        },
        adjustSubmitting: false,
        openAdjust(item) {
            $wire.clearErrors();
            this.adjustItem = item;
            this.adjustDirection = 'add';
            this.adjustQuantity = '';
            this.adjustReason = '';
            this.confirmingRemove = false;
            this.adjustSubmitting = false;
            this.adjustOpen = true;
        },
        closeAdjust() {
            $wire.clearErrors();
            this.adjustOpen = false;
            this.confirmingRemove = false;
            this.adjustSubmitting = false;
        },
        submitAdjust() {
            if (this.adjustSubmitting) return;
            this.adjustSubmitting = true;

            const qty = parseInt(this.adjustQuantity);
            const qtyArg = isNaN(qty) ? null : qty;

            // Remove, first click: ask the server whether this would pass
            // BEFORE showing the confirmation screen.
            if (this.adjustDirection === 'remove' && !this.confirmingRemove) {
                $wire.validateAdjustment(this.adjustItem.id, this.adjustDirection, qtyArg, this.adjustReason)
                    .then((ok) => { if (ok) this.confirmingRemove = true; })
                    .finally(() => { this.adjustSubmitting = false; });
                return;
            }

            // Add, or Remove after confirming: the real save.
            $wire.adjustStock(this.adjustItem.id, this.adjustDirection, qtyArg, this.adjustReason)
                .then((ok) => { if (!ok) this.confirmingRemove = false; })
                .finally(() => { this.adjustSubmitting = false; });
        }
    }"
    @item-saved.window="close()"
    @adjustment-saved.window="closeAdjust()"
    @import-finished.window="importOpen = false; importResultsOpen = true"
>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Items</h1>
        <div class="flex items-center gap-2 flex-wrap">
            @can('import items')
                <button
                    type="button"
                    @click="importOpen = true"
                    class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                >
                    Import
                </button>
            @endcan
            <button
                type="button"
                wire:click="exportExcel"
                class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition"
            >
                Export
            </button>
            @can('create items')
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-2"
                >
                    + Add Item
                </button>
            @endcan
        </div>
    </div>

    <div class="flex items-center gap-4 mb-4 flex-wrap">
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="{{ \App\Models\CompanySettings::barcodesEnabled() ? 'Search or scan barcode...' : 'Search by name...' }}"
            class="flex-1 max-w-sm rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"
        >

        <select wire:model.live="categoryFilter" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="unitFilter" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
            <option value="">All Units</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}">{{ $unit->name }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
            <input type="checkbox" wire:model.live="showInactive" class="rounded border-gray-300 text-brand-blue focus:ring-brand-blue">
            Show inactive
        </label>
        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 sm:ml-auto">
            Show
            <select wire:model.live="perPage" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                @foreach ([15, 30, 50, 100] as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="mb-3">{{ $items->links() }}</div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto">
        <table class="max-sm:whitespace-nowrap w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                <tr>
                    @barcodes<th class="px-4 py-3 font-medium">Barcode</th>@endbarcodes
                    <th class="px-4 py-3 font-medium">
                    <button type="button" wire:click="applySort('name')" class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-gray-200">
                        Name
                        @if ($sortBy === 'name')
                            <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                        @endif
                    </button>
                </th>
                    <th class="px-4 py-3 font-medium">Category</th>
                    <th class="px-4 py-3 font-medium">Unit</th>
                    <th class="px-4 py-3 font-medium text-right">
                        <button type="button" wire:click="applySort('cost_price')" class="flex items-center gap-1 ml-auto hover:text-gray-700 dark:hover:text-gray-200">
                            Cost
                            @if ($sortBy === 'cost_price')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3 font-medium text-right">
                        <button type="button" wire:click="applySort('selling_price')" class="flex items-center gap-1 ml-auto hover:text-gray-700 dark:hover:text-gray-200">
                            Selling
                            @if ($sortBy === 'selling_price')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3 font-medium text-right whitespace-nowrap">Discount Price</th>
                    <th class="px-4 py-3 font-medium text-right">
                        <button type="button" wire:click="applySort('current_stock')" class="flex items-center gap-1 ml-auto hover:text-gray-700 dark:hover:text-gray-200">
                            Stock
                            @if ($sortBy === 'current_stock')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3 font-medium w-24">Status</th>
                    <th class="px-4 py-3 font-medium w-28">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($items as $item)
                    <tr wire:key="item-{{ $item->id }}">
                        @barcodes<td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $item->barcode }}</td>@endbarcodes
                        <td class="px-4 py-3 text-gray-900 dark:text-gray-100">{{ $item->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $item->category->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $item->unit->short_code ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ number_format($item->cost_price, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100">{{ number_format($item->selling_price, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-gray-400">{{ $item->discount_price === null ? '—' : number_format($item->discount_price, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            <span class="{{ $item->isLowStock() ? 'text-red-600 dark:text-red-400 font-medium' : 'text-gray-700 dark:text-gray-300' }}">
                                {{ $item->current_stock }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                @can('edit items')
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleActive({{ $item->id }})"
                                        class="relative inline-flex h-5 w-9 flex-shrink-0 items-center rounded-full transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-brand-blue focus:ring-offset-1
                                            {{ $item->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}"
                                        role="switch"
                                        aria-checked="{{ $item->is_active ? 'true' : 'false' }}"
                                    >
                                        <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform duration-200 ease-in-out {{ $item->is_active ? 'translate-x-[18px]' : 'translate-x-1' }}"></span>
                                    </button>
                                @endcan
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1">
                                @can('view stock history')
                                    <a href="{{ route('inventory.items.history', $item->id) }}"
                                        title="Stock History"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-brand-blue hover:bg-brand-blue/10 dark:text-gray-500 dark:hover:text-brand-blue transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </a>
                                @endcan
                                @can('adjust stock')
                                    <button type="button" @click="openAdjust(@js($item))"
                                        title="Adjust Stock"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-brand-blue hover:bg-brand-blue/10 dark:text-gray-500 dark:hover:text-brand-blue transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                        </svg>
                                    </button>
                                @endcan
                                @can('edit items')
                                    <button type="button" @click="openEdit(@js($item))"
                                        title="Edit Item"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-brand-blue hover:bg-brand-blue/10 dark:text-gray-500 dark:hover:text-brand-blue transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                @endcan
                                @can('delete items')
                                    <button type="button" @click="confirmId = {{ $item->id }}; confirmName = '{{ addslashes($item->name) }}'; confirmOpen = true"
                                        title="Delete Item"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 dark:text-gray-500 dark:hover:text-red-400 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-8 text-center text-gray-400">No items found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $items->links() }}
    </div>

    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="confirmOpen = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden" @click.stop>
            <div class="px-6 py-5">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Delete Item</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Delete <span class="font-medium text-gray-700 dark:text-gray-300" x-text="confirmName"></span>? This can't be undone.
                </p>
            </div>
            <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                <button type="button" @click="confirmOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                <button type="button" @click="$wire.delete(confirmId); confirmOpen = false"
                    class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 shadow-sm transition">
                    Delete
                </button>
            </div>
        </div>
    </div>

    {{-- Import Modal --}}
    <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="importOpen = false"></div>

        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Import Items</h2>
                <button type="button" @click="importOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <div class="px-6 py-5 space-y-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Upload an .xlsx file with @barcodes Barcode, @endbarcodes Name, Category, Unit, Cost Price, Selling Price, Reorder Level and (optional) Discount Price columns.
                    Rows with duplicate @barcodes barcodes @else names @endbarcodes or unknown categories/units will be skipped and reported.
                </p>

                <button type="button" wire:click="downloadTemplate" class="text-brand-blue hover:underline text-sm font-medium">
                    Download template
                </button>

                <div>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls" class="block w-full text-sm text-gray-600 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-blue/10 file:text-brand-blue file:text-sm file:font-medium hover:file:bg-brand-blue/20">
                    @error('importFile') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="importFile" class="text-xs text-gray-400 mt-1.5">Uploading...</div>
                </div>
            </div>

            <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                <button type="button" @click="importOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                    Cancel
                </button>
                <button
                    type="button"
                    wire:click="importExcel"
                    wire:loading.attr="disabled"
                    wire:target="importExcel"
                    class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="importExcel">Import</span>
                    <span wire:loading wire:target="importExcel">Importing...</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Import Results Modal --}}
    <div x-show="importResultsOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="importResultsOpen = false"></div>

        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Import Results</h2>
                <button type="button" @click="importResultsOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <div class="px-6 py-5 space-y-4 max-h-[60vh] overflow-y-auto">
                <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg px-4 py-3">
                    <p class="text-sm text-green-800 dark:text-green-300 font-medium">
                        {{ $importResults['imported'] ?? 0 }} item(s) imported successfully.
                    </p>
                </div>

                @if (! empty($importResults['skipped']))
                    <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ count($importResults['skipped']) }} row(s) skipped:
                        </p>
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($importResults['skipped'] as $skip)
                                <div class="px-4 py-2.5 text-sm">
                                    <span class="font-medium text-gray-700 dark:text-gray-200">Row {{ $skip['row'] }}:</span>
                                    <span class="text-red-600 dark:text-red-400">{{ $skip['reason'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex justify-end px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                <button type="button" @click="importResultsOpen = false" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition">
                    Close
                </button>
            </div>
        </div>
    </div>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="close()"></div>

        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100" x-text="editingId ? 'Edit Item' : 'Add Item'"></h2>
                <button type="button" @click="close()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>

            <form @submit.prevent="submit()" class="px-6 py-5 space-y-5 max-h-[70vh] overflow-y-auto">
                @barcodes
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Barcode</label>
                    <input
                        type="text"
                        x-model="form.barcode"
                        @input="cleared.barcode = true; barcodeTakenBy = null"
                        @change="checkBarcode()"
                        @keydown.enter.prevent="scanned()"
                        x-ref="barcodeInput"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm font-mono focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="Scan or type barcode"
                    >
                    @error('barcode') <p x-show="!cleared.barcode" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    <p x-show="barcodeTakenBy" x-cloak class="text-amber-600 dark:text-amber-400 text-xs mt-1.5">This barcode already belongs to "<span x-text="barcodeTakenBy"></span>".</p>
                </div>
                @endbarcodes

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name</label>
                    <input
                        type="text"
                        x-model="form.name"
                        @input="cleared.name = true"
                        x-ref="nameInput"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="e.g. Castrol GTX 20W-50 1L"
                    >
                    @error('name') <p x-show="!cleared.name" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Category combobox --}}
                    <div class="relative" @click.outside="closeCategory()">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Category</label>
                        <input
                            type="text"
                            x-model="categorySearch"
                            @focus="categoryDropdownOpen = true; categorySearch = ''; categoryIndex = 0"
                            @click="categoryDropdownOpen = true"
                            @input="categoryDropdownOpen = true; categoryIndex = 0"
                            @keydown.arrow-down.prevent="moveCategory(1)"
                            @keydown.arrow-up.prevent="moveCategory(-1)"
                            @keydown.enter.prevent="enterCategory()"
                            @keydown.escape.prevent.stop="closeCategory()"
                            @keydown.tab="tabCategory()"
                            :placeholder="selectedCategoryName || 'Select category'"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                            autocomplete="off"
                        >
                        <div
                            x-show="categoryDropdownOpen"
                            x-ref="categoryList"
                            x-cloak
                            class="absolute z-10 mt-1 w-full max-h-48 overflow-y-auto bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg"
                        >
                            <template x-if="filteredCategories.length === 0">
                                <div class="px-3.5 py-2.5 text-sm text-gray-400">No matches.</div>
                            </template>
                            <template x-for="(cat, index) in filteredCategories" :key="cat.id">
                                <button
                                    type="button"
                                    @click="selectCategory(cat)"
                                    @mouseenter="categoryIndex = index"
                                    :data-active="index === categoryIndex"
                                    class="w-full text-left px-3.5 py-2.5 text-sm hover:bg-brand-blue/10 dark:hover:bg-brand-blue/20 transition"
                                    :class="[form.item_category_id == cat.id ? 'text-brand-blue font-medium' : 'text-gray-700 dark:text-gray-200', index === categoryIndex ? 'bg-brand-blue/10 dark:bg-brand-blue/20' : '']"
                                    x-text="cat.name"
                                ></button>
                            </template>
                            @can('manage categories')
                                <button type="button" @click="startCategory()" class="w-full text-left px-3.5 py-2.5 text-sm font-medium text-brand-blue border-t border-gray-100 dark:border-gray-700 hover:bg-brand-blue/10">+ Add new category</button>
                            @endcan
                        </div>
                        @can('manage categories')
                            <div x-show="addingCategory" x-cloak class="mt-2 space-y-2 rounded-lg border border-brand-blue/40 p-3">
                                <input type="text" x-model="newCategoryName" x-ref="newCategoryInput" @keydown.enter.prevent="addCategory()" placeholder="Category name" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                                @error('newCategoryName') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="addingCategory = false; $wire.clearErrors()" class="px-3 py-1.5 text-sm text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">Cancel</button>
                                    <button type="button" @click="addCategory()" :disabled="saving" class="px-3 py-1.5 text-sm font-medium text-white bg-brand-blue rounded-lg disabled:opacity-50">Add</button>
                                </div>
                            </div>
                        @endcan
                        @error('item_category_id') <p x-show="!cleared.item_category_id" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Unit combobox --}}
                    <div class="relative" @click.outside="closeUnit()">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Unit</label>
                        <input
                            type="text"
                            x-model="unitSearch"
                            @focus="unitDropdownOpen = true; unitSearch = ''; unitIndex = 0"
                            @click="unitDropdownOpen = true"
                            @input="unitDropdownOpen = true; unitIndex = 0"
                            @keydown.arrow-down.prevent="moveUnit(1)"
                            @keydown.arrow-up.prevent="moveUnit(-1)"
                            @keydown.enter.prevent="enterUnit()"
                            @keydown.escape.prevent.stop="closeUnit()"
                            @keydown.tab="tabUnit()"
                            :placeholder="selectedUnitName || 'Select unit'"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                            autocomplete="off"
                        >
                        <div
                            x-show="unitDropdownOpen"
                            x-ref="unitList"
                            x-cloak
                            class="absolute z-10 mt-1 w-full max-h-48 overflow-y-auto bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg"
                        >
                            <template x-if="filteredUnits.length === 0">
                                <div class="px-3.5 py-2.5 text-sm text-gray-400">No matches.</div>
                            </template>
                            <template x-for="(unit, index) in filteredUnits" :key="unit.id">
                                <button
                                    type="button"
                                    @click="selectUnit(unit)"
                                    @mouseenter="unitIndex = index"
                                    :data-active="index === unitIndex"
                                    class="w-full text-left px-3.5 py-2.5 text-sm hover:bg-brand-blue/10 dark:hover:bg-brand-blue/20 transition"
                                    :class="[form.unit_id == unit.id ? 'text-brand-blue font-medium' : 'text-gray-700 dark:text-gray-200', index === unitIndex ? 'bg-brand-blue/10 dark:bg-brand-blue/20' : '']"
                                    x-text="`${unit.name} (${unit.short_code})`"
                                ></button>
                            </template>
                            @can('manage units')
                                <button type="button" @click="startUnit()" class="w-full text-left px-3.5 py-2.5 text-sm font-medium text-brand-blue border-t border-gray-100 dark:border-gray-700 hover:bg-brand-blue/10">+ Add new unit</button>
                            @endcan
                        </div>
                        @can('manage units')
                            <div x-show="addingUnit" x-cloak class="mt-2 space-y-2 rounded-lg border border-brand-blue/40 p-3">
                                <input type="text" x-model="newUnitName" x-ref="newUnitInput" @keydown.enter.prevent="addUnit()" placeholder="Unit name, e.g. Piece" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                                @error('newUnitName') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                                <input type="text" x-model="newUnitCode" @keydown.enter.prevent="addUnit()" placeholder="Short code, e.g. pcs" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                                @error('newUnitCode') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror
                                <div class="flex justify-end gap-2">
                                    <button type="button" @click="addingUnit = false; $wire.clearErrors()" class="px-3 py-1.5 text-sm text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">Cancel</button>
                                    <button type="button" @click="addUnit()" :disabled="saving" class="px-3 py-1.5 text-sm font-medium text-white bg-brand-blue rounded-lg disabled:opacity-50">Add</button>
                                </div>
                            </div>
                        @endcan
                        @error('unit_id') <p x-show="!cleared.unit_id" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Cost Price</label>
                        <input
                            type="number" step="0.01" min="0"
                            x-model="form.cost_price"
                            @input="cleared.cost_price = true"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                            placeholder="0.00"
                        >
                        @error('cost_price') <p x-show="!cleared.cost_price" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Selling Price</label>
                        <input
                            type="number" step="0.01" min="0"
                            x-model="form.selling_price"
                            @input="cleared.selling_price = true"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                            placeholder="0.00"
                        >
                        @error('selling_price') <p x-show="!cleared.selling_price" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Discount Price <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input
                        type="number" step="0.01" min="0"
                        x-model="form.discount_price"
                        @input="cleared.discount_price = true"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                        placeholder="Leave empty if none"
                    >
                    <p class="text-xs text-gray-400 mt-1.5">A lower price the cashier can give to selected customers.</p>
                    <p x-show="Number(form.discount_price) > 0 && Number(form.discount_price) < Number(form.cost_price)" x-cloak class="text-amber-600 dark:text-amber-400 text-xs mt-1">This is below the cost price, so you would sell at a loss.</p>
                    @error('discount_price') <p x-show="!cleared.discount_price" class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reorder Level</label>
                    <input
                        type="number" min="0"
                        x-model="form.reorder_level"
                        class="w-full max-w-[160px] rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                    >
                    <p class="text-xs text-gray-400 mt-1.5">Low-stock warning triggers at or below this quantity.</p>
                    @error('reorder_level') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700 -mx-6 px-6 pb-1">
                    <button type="button" @click="close()" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit" :disabled="submitting" :class="submitting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition">
                        <span x-show="!submitting">Save</span>
                        <span x-show="submitting">Saving...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="adjustOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="closeAdjust()"></div>

        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    Adjust Stock — <span x-text="adjustItem?.name"></span>
                </h2>
                <button type="button" @click="closeAdjust()" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            @if ($errors->any())
                <div class="mx-6 mt-5 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg px-4 py-3">
                    @foreach ($errors->all() as $error)
                        <p class="text-sm text-red-700 dark:text-red-300">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <template x-if="!confirmingRemove">
                <form @submit.prevent="submitAdjust()" class="px-6 py-5 space-y-5">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Current stock: <span class="font-medium text-gray-900 dark:text-gray-100" x-text="adjustItem?.current_stock"></span>
                    </p>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Adjustment Type</label>
                        <div class="flex gap-2">
                            <button type="button" @click="adjustDirection = 'add'"
                                class="flex-1 py-2.5 rounded-lg text-sm font-medium border transition"
                                :class="adjustDirection === 'add' ? 'bg-green-50 border-green-500 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300'">
                                + Add Stock
                            </button>
                            <button type="button" @click="adjustDirection = 'remove'"
                                class="flex-1 py-2.5 rounded-lg text-sm font-medium border transition"
                                :class="adjustDirection === 'remove' ? 'bg-red-50 border-red-500 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300'">
                                − Remove Stock
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Quantity</label>
                        <input type="number" min="1" x-model="adjustQuantity"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition"
                            placeholder="0">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reason</label>
                        <textarea x-model="adjustReason" rows="3"
                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none transition resize-none"
                            placeholder="e.g. Damaged in storage, physical count correction..."></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-700 -mx-6 px-6 pb-1">
                        <button type="button" @click="closeAdjust()" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                            Cancel
                        </button>
                        <button type="submit" :disabled="adjustSubmitting" :class="adjustSubmitting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90 shadow-sm transition">
                            Save
                        </button>
                    </div>
                </form>
            </template>

            <template x-if="confirmingRemove">
                <div class="px-6 py-5 space-y-4">
                    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-4">
                        <p class="text-sm text-red-800 dark:text-red-300">
                            Remove <span class="font-semibold" x-text="adjustQuantity"></span> units from
                            <span class="font-semibold" x-text="adjustItem?.name"></span>?
                            This will reduce recorded stock and cannot be automatically undone.
                        </p>
                    </div>
                    <div class="flex justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700 -mx-6 px-6 pb-1">
                        <button type="button" @click="confirmingRemove = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                            Go Back
                        </button>
                        <button type="button" @click="submitAdjust()" :disabled="adjustSubmitting" :class="adjustSubmitting ? 'opacity-50 cursor-not-allowed' : ''" class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 shadow-sm transition">
                            Confirm Remove
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>