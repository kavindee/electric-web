<div
    x-data="{
        customerSearchOpen: false,
        itemSearchOpen: false,
    }"
    @item-added.window="itemSearchOpen = false; $refs.itemSearch.focus()"
    @sale-completed.window="
        $dispatch('toast', { message: 'Sale ' + $event.detail.invoiceNo + ' completed successfully.' });
        window.open('/pos/sales/' + $event.detail.saleId + '/receipt', '_blank');
    "
>
    <div class="grid grid-cols-3 gap-6">
        <!-- LEFT: Item search + cart (2/3 width) -->
        <div class="col-span-2">
            <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100 mb-4">New Sale</h1>

            <div class="flex gap-2 mb-4">
                <div class="relative flex-1" @click.outside="itemSearchOpen = false">
                    <input
                        type="text"
                        wire:model.live="itemSearch"
                        x-ref="itemSearch"
                        wire:keydown.enter="addFirstMatch"
                        @keydown.enter="$el.select()"
                        @focus="itemSearchOpen = true"
                        @input="itemSearchOpen = true"
                        placeholder="{{ \App\Models\CompanySettings::barcodesEnabled() ? 'Scan or search barcode/name...' : 'Search by item name...' }}"
                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-4 py-3 text-base font-mono focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none"
                        autofocus
                    >
                    <div x-show="itemSearchOpen" x-cloak class="absolute z-10 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg overflow-hidden max-h-96 overflow-y-auto">
                        @forelse ($this->itemResults as $result)
                            <button type="button" wire:click="addItem({{ $result->id }})" @click="itemSearchOpen = false" class="w-full text-left px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-50 dark:border-gray-700/50 last:border-b-0">
                                <div class="flex justify-between items-start">
                                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $result->name }}</span>
                                    @barcodes<span class="font-mono text-xs text-gray-400 shrink-0 ml-2">{{ $result->barcode }}</span>@endbarcodes
                                </div>
                                <div class="flex justify-between items-center mt-1">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $result->category->name ?? 'Uncategorized' }} · {{ $result->current_stock }} in stock
                                    </span>
                                    <span class="text-right">
                                        <span class="block text-sm font-semibold text-brand-blue">{{ number_format($result->selling_price, 2) }}</span>
                                        @if ($result->discount_price !== null)
                                            <span class="block text-xs font-medium text-green-600 dark:text-green-400">Discount price {{ number_format($result->discount_price, 2) }}</span>
                                        @endif
                                    </span>
                                </div>
                            </button>
                        @empty
                            <div class="px-4 py-3 text-sm text-gray-400">No matching items.</div>
                        @endforelse
                        {{-- A full page means there may be more: fetch them when this scrolls into view. --}}
                        @if ($this->itemResults->count() >= $resultLimit)
                            <div wire:key="more-{{ $resultLimit }}" x-intersect.once="$wire.loadMoreItems()" class="px-4 py-3 text-center text-xs text-gray-400">Loading more items...</div>
                        @endif
                    </div>
                </div>

                <select wire:model.live="itemCategoryFilter" @change="itemSearchOpen = true"
                    class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3 py-3 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none w-48 shrink-0">
                    <option value="">All Categories</option>
                    @foreach ($itemCategories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            @error('cart') <p class="text-red-500 text-sm mb-3">{{ $message }}</p> @enderror

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-x-auto mb-4">
                <table class="max-sm:whitespace-nowrap w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-3 py-2 font-medium">Item</th>
                            <th class="px-3 py-2 font-medium w-20">Qty</th>
                            <th class="px-3 py-2 font-medium w-24">Price</th>
                            <th class="px-3 py-2 font-medium w-36">Discount</th>
                            <th class="px-3 py-2 font-medium text-right w-28">Line Total</th>
                            <th class="px-3 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($cart as $itemId => $line)
                            <tr wire:key="cart-{{ $itemId }}">
                                <td class="px-3 py-2 text-gray-900 dark:text-gray-100">
                                    {{ $line['name'] }}
                                    @barcodes<span class="block text-xs font-mono text-gray-400">{{ $line['barcode'] }}</span>@endbarcodes
                                    @if (($line['discount_price'] ?? null) !== null)
                                        <label class="mt-1 flex items-center gap-1.5 text-xs font-medium text-green-700 dark:text-green-400 cursor-pointer">
                                            <input type="checkbox" wire:model.live="cart.{{ $itemId }}.use_discount_price" class="rounded border-gray-300 text-brand-blue focus:ring-brand-blue">
                                            Give discount price ({{ number_format($line['discount_price'], 2) }})
                                        </label>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" min="1" max="{{ $line['max_stock'] }}" wire:model.blur="cart.{{ $itemId }}.quantity" class="w-16 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                                    @if (isset($qtyWarnings[$itemId]))
                                        <p class="text-red-500 text-xs mt-1 whitespace-nowrap">{{ $qtyWarnings[$itemId] }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    @can('override sale price')
                                        <input type="number" step="0.01" min="0" wire:model.blur="cart.{{ $itemId }}.unit_price" class="w-20 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                                    @else
                                        <span class="text-gray-700 dark:text-gray-300">{{ number_format($line['unit_price'], 2) }}</span>
                                    @endcan
                                </td>
                                <td class="px-3 py-2">
                                    @if (! empty($line['use_discount_price']))
                                        <span class="text-green-700 dark:text-green-400 font-medium">{{ number_format($this->lineDiscountAmount($line), 2) }}</span>
                                    @endif
                                    <div class="flex items-center gap-1 {{ ! empty($line['use_discount_price']) ? 'hidden' : '' }}">
                                        <input type="number" step="0.01" min="0" wire:model.blur="cart.{{ $itemId }}.discount_value" class="w-16 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                                        <select wire:model.blur="cart.{{ $itemId }}.discount_type" class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-1 py-1.5 text-xs">
                                            <option value="fixed">Rs.</option>
                                            <option value="percent">%</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-right text-gray-900 dark:text-gray-100">
                                    {{ number_format(($line['quantity'] * $line['unit_price']) - $this->lineDiscountAmount($line), 2) }}
                                </td>
                                <td class="px-3 py-2">
                                    <button type="button" wire:click="removeItem({{ $itemId }})" class="text-gray-400 hover:text-red-600">×</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-8 text-center text-gray-400">Cart is empty. Scan or search to add items.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Customer section -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Customer <span class="text-gray-400 font-normal">(required for credit sales)</span></h2>

                @if ($selectedCustomer)
                    <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-900/50 rounded-lg px-4 py-2.5">
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $selectedCustomer->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $selectedCustomer->phone ?: '—' }} · Dues: {{ number_format($selectedCustomer->dues_balance, 2) }}</p>
                        </div>
                        <button type="button" wire:click="clearCustomer" class="text-sm text-gray-400 hover:text-red-600">Remove</button>
                    </div>
                @else
                    <div class="flex gap-2">
                        <div class="relative flex-1" @click.outside="customerSearchOpen = false">
                            <input type="text" wire:model.live.debounce.300ms="customerSearch"
                                @focus="customerSearchOpen = true"
                                @input="customerSearchOpen = true"
                                placeholder="Search customer by name or phone..."
                                class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2 text-sm focus:border-brand-blue focus:ring-1 focus:ring-brand-blue outline-none">
                            <div x-show="customerSearchOpen" x-cloak class="absolute z-10 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg overflow-hidden max-h-72 overflow-y-auto">
                                @forelse ($this->customerResults as $result)
                                    <button type="button" wire:click="selectCustomer({{ $result->id }})" @click="customerSearchOpen = false" class="w-full text-left px-4 py-2.5 text-sm hover:bg-gray-50 dark:hover:bg-gray-700">
                                        {{ $result->name }} <span class="text-gray-400 text-xs">{{ $result->phone }}</span>
                                    </button>
                                @empty
                                    <div class="px-4 py-3 text-sm text-gray-400">No matching customers.</div>
                                @endforelse
                            </div>
                        </div>
                        @can('create customers')
                            <button type="button" wire:click="$dispatch('open-customer-form', { context: 'quick' })" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 whitespace-nowrap">
                                + Quick Add
                            </button>
                        @endcan
                    </div>
                @endif
                @error('customer') <p class="text-red-500 text-xs mt-2">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- RIGHT: Totals + Payment (1/3 width) -->
        <div>
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 sticky top-4">
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Summary</h2>

                <div class="space-y-2 text-sm mb-4 pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex justify-between text-gray-500 dark:text-gray-400">
                        <span>Subtotal</span><span>{{ number_format($this->subtotal, 2) }}</span>
                    </div>

                    @if ($this->itemDiscountTotal > 0)
                        <div class="flex justify-between text-gray-500 dark:text-gray-400">
                            <span>Item Discounts</span><span>−{{ number_format($this->itemDiscountTotal, 2) }}</span>
                        </div>
                    @endif

                    <div class="pt-1">
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-gray-500 dark:text-gray-400">Bill Discount</span>
                            @if ($this->billDiscountAmount > 0)
                                <span class="text-gray-500 dark:text-gray-400">−{{ number_format($this->billDiscountAmount, 2) }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-1.5">
                            <input type="number" step="0.01" min="0" wire:model.blur="billDiscountValue" placeholder="0"
                                class="w-20 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                            <select wire:model.blur="billDiscountType"
                                class="rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-1.5 py-1.5 text-xs">
                                <option value="fixed">Rs.</option>
                                <option value="percent">%</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-between text-lg font-semibold text-gray-900 dark:text-gray-100 pt-2">
                        <span>Grand Total</span><span>{{ number_format($this->grandTotal, 2) }}</span>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Payment</h3>
                        <button type="button" wire:click="addPaymentLine" class="text-xs text-brand-blue hover:underline">+ Add method</button>
                    </div>

                    @foreach ($payments as $index => $payment)
                        <div class="flex gap-2 mb-2" wire:key="payment-{{ $index }}">
                            <select wire:model.blur="payments.{{ $index }}.account_id" class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                                <option value="">Account</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" step="0.01" min="0" wire:model.blur="payments.{{ $index }}.amount" placeholder="0.00" class="w-24 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-2 py-1.5 text-sm">
                            <button type="button" wire:click="removePaymentLine({{ $index }})" class="text-gray-400 hover:text-red-600 px-1">×</button>
                        </div>
                    @endforeach

                    @if (empty($payments))
                        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-800 rounded-lg p-3 mt-1">
                            <p class="text-sm font-medium text-amber-800 dark:text-amber-300 mb-2">
                                ⚠ No payment added — this sale will be recorded entirely on credit.
                            </p>
                            <label class="flex items-center gap-2 text-sm text-amber-800 dark:text-amber-300 cursor-pointer">
                                <input type="checkbox" wire:model.live="confirmFullCredit" class="rounded border-amber-400 text-brand-blue focus:ring-brand-blue">
                                I confirm this is intentional — full credit sale
                            </label>
                            @error('confirm_credit') <p class="text-red-600 dark:text-red-400 text-xs mt-1.5">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @error('payments') <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1 text-sm mb-5 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <div class="flex justify-between text-gray-500 dark:text-gray-400">
                        <span>Paid</span><span>{{ number_format($this->totalPaid, 2) }}</span>
                    </div>
                    <div class="flex justify-between font-medium {{ $this->balanceDue > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                        <span>Balance Due</span><span>{{ number_format($this->balanceDue, 2) }}</span>
                    </div>
                </div>

                <button
                    type="button"
                    wire:click="completeSale"
                    wire:loading.attr="disabled"
                    wire:target="completeSale"
                    class="w-full py-3 bg-brand-blue text-white font-semibold rounded-lg hover:bg-brand-blue/90 shadow-sm disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="completeSale">Complete Sale</span>
                    <span wire:loading wire:target="completeSale">Processing...</span>
                </button>
            </div>
        </div>
    </div>

    <livewire:customers.customer-form />
</div>