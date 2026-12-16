<div x-data="{ cancelOpen: false, reason: '' }">
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6 print:hidden">
        <a href="{{ route('pos.sales.index') }}" class="text-sm text-brand-blue hover:underline">← Back to Sales</a>
        <div class="flex gap-3 flex-wrap">
            @unless ($sale->trashed())
            <a href="{{ route('pos.sales.receipt', $sale) }}" target="_blank" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">Print Receipt</a>
            <a href="{{ route('pos.sales.invoice', $sale) }}" target="_blank" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">A4 Invoice</a>
            @can('initiate return')
                @if ($sale->status !== 'returned')
                    <a href="{{ route('pos.returns.create', $sale->id) }}" class="px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">Initiate Return</a>
                @endif
            @endcan
            @if (auth()->user()->canCancelSales())
                <button type="button" @click="cancelOpen = true" class="px-4 py-2 border border-red-300 dark:border-red-800 text-red-600 dark:text-red-400 text-sm font-medium rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20">Cancel Sale</button>
            @endif
            @endunless
        </div>
    </div>

    @if ($sale->trashed())
        <div class="mb-6 rounded-lg border border-red-300 dark:border-red-800 bg-red-50 dark:bg-red-900/20 p-4 text-sm text-red-700 dark:text-red-300">
            <p class="font-semibold">This sale was cancelled.</p>
            <p>By {{ $sale->cancelledBy->name ?? '—' }} on {{ $sale->deleted_at->format('d M Y, h:i A') }}. Reason: {{ $sale->cancel_reason }}</p>
        </div>
    @elseif ($preview)
        <div x-show="cancelOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center px-4">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm" @click="cancelOpen = false"></div>
            <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-2">Cancel {{ $sale->invoice_no }}</h2>

                @if ($preview['blocked'])
                    <p class="text-sm text-red-600 dark:text-red-400 mb-5">{{ $preview['blocked'] }}</p>
                    <div class="flex justify-end">
                        <button type="button" @click="cancelOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Close</button>
                    </div>
                @else
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">This is what will change. It cannot be undone.</p>

                <div class="mb-4 space-y-3 text-sm">
                    <div>
                        <p class="font-medium text-gray-700 dark:text-gray-300 mb-1">Stock goes back</p>
                        <ul class="rounded-lg border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($preview['items'] as $row)
                                <li class="flex justify-between gap-3 px-3 py-2">
                                    <span class="text-gray-800 dark:text-gray-200">{{ $row['name'] }} <span class="text-green-600 dark:text-green-400">+{{ $row['quantity'] }}</span></span>
                                    <span class="text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $row['before'] }} → {{ $row['after'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($preview['accounts'])
                        <div>
                            <p class="font-medium text-gray-700 dark:text-gray-300 mb-1">Money taken out</p>
                            <ul class="rounded-lg border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach ($preview['accounts'] as $row)
                                    <li class="px-3 py-2">
                                        <div class="flex justify-between gap-3">
                                            <span class="text-gray-800 dark:text-gray-200">{{ $row['name'] }}</span>
                                            <span class="text-red-600 dark:text-red-400">−{{ number_format($row['amount'], 2) }}</span>
                                        </div>
                                        <p class="text-xs text-gray-400 text-right">Balance {{ number_format($row['before'], 2) }} → {{ number_format($row['after'], 2) }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($preview['customer'])
                        <div>
                            <p class="font-medium text-gray-700 dark:text-gray-300 mb-1">Customer credit removed</p>
                            <p class="flex justify-between gap-3 rounded-lg border border-gray-200 dark:border-gray-700 px-3 py-2">
                                <span class="text-gray-800 dark:text-gray-200">{{ $preview['customer']['name'] }} owes</span>
                                <span class="text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ number_format($preview['customer']['before'], 2) }} → {{ number_format($preview['customer']['after'], 2) }}</span>
                            </p>
                        </div>
                    @endif

                    <p class="text-gray-500 dark:text-gray-400">{{ number_format($sale->total_amount, 2) }} is removed from sales totals and reports. The bill stays in history as Cancelled.</p>
                </div>

                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reason</label>
                <input type="text" x-model="reason" maxlength="500" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 px-3.5 py-2.5 text-sm">
                @error('cancel') <p class="text-red-500 text-xs mt-2">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" @click="cancelOpen = false" class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Keep Sale</button>
                    <button type="button" @click="$wire.cancelSale(reason)" wire:loading.attr="disabled" wire:target="cancelSale" class="px-5 py-2.5 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 disabled:opacity-50">Cancel Sale</button>
                </div>
                @endif
            </div>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="flex-wrap gap-3 flex justify-between items-start mb-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $sale->invoice_no }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $sale->sale_date->format('d M Y, h:i A') }}</p>
            </div>
            @php
                $statusStyles = [
                    'completed' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400',
                    'partially_returned' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400',
                    'returned' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
                ];
            @endphp
            <span class="inline-flex items-center text-xs font-medium px-3 py-1.5 rounded-full {{ $sale->trashed() ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' : ($statusStyles[$sale->status] ?? '') }}">
                {{ $sale->trashed() ? 'Cancelled' : ucfirst(str_replace('_', ' ', $sale->status)) }}
            </span>
        </div>

        <div class="grid grid-cols-3 gap-4 mb-6 text-sm">
            <div><p class="text-gray-500 dark:text-gray-400">Customer</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $sale->customer->name ?? 'Walk-in' }}</p></div>
            <div><p class="text-gray-500 dark:text-gray-400">Cashier</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $sale->cashier->name ?? '—' }}</p></div>
            <div><p class="text-gray-500 dark:text-gray-400">Payment Method(s)</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $sale->accountTransactions->pluck('account.name')->unique()->join(', ') ?: 'Credit only' }}</p></div>
        </div>

        <div class="overflow-x-auto print:overflow-visible">
            <table class="max-sm:whitespace-nowrap w-full text-sm mb-6">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-2 font-medium">Item</th>
                        <th class="px-3 py-2 font-medium text-right">Qty</th>
                        <th class="px-3 py-2 font-medium text-right">Unit Price</th>
                        <th class="px-3 py-2 font-medium text-right">Discount</th>
                        <th class="px-3 py-2 font-medium text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($sale->items as $line)
                        <tr>
                            <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ $line->item->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-right">{{ $line->quantity }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($line->unit_price, 2) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($line->discount_amount, 2) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($line->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end mb-6">
            <div class="w-64 space-y-1 text-sm">
                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Subtotal</span><span>{{ number_format($sale->subtotal, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Discount</span><span>−{{ number_format($sale->discount_amount, 2) }}</span></div>
                <div class="flex justify-between font-medium"><span>Total</span><span>{{ number_format($sale->total_amount, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Paid at checkout</span><span>{{ number_format($sale->paid_amount, 2) }}</span></div>

                @if ($sale->due_amount > 0)
                    <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Paid since (on credit)</span><span>{{ number_format($this->amountSettled, 2) }}</span></div>
                    <div class="flex justify-between pt-1 border-t border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Currently due</span>
                        @if ($this->currentlyDue <= 0.01)
                            <span class="inline-flex items-center text-xs font-medium px-2.5 py-1 rounded-full bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">Paid in full</span>
                        @else
                            <span class="font-semibold text-red-600 dark:text-red-400">{{ number_format($this->currentlyDue, 2) }}</span>
                        @endif
                    </div>
                @else
                    <div class="flex justify-between pt-1 border-t border-gray-100 dark:border-gray-700"><span class="text-gray-500 dark:text-gray-400">Due</span><span class="font-semibold">0.00</span></div>
                @endif
            </div>
        </div>

        @if ($sale->paymentAllocations->isNotEmpty())
            <div class="mb-6">
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Payments Applied to This Invoice</h2>
                <div class="overflow-x-auto print:overflow-visible">
                    <table class="max-sm:whitespace-nowrap w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="px-3 py-2 font-medium">Date</th>
                                <th class="px-3 py-2 font-medium text-right">Amount Applied</th>
                                <th class="px-3 py-2 font-medium">Note</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($sale->paymentAllocations as $allocation)
                                <tr>
                                    <td class="px-3 py-2 text-gray-500 dark:text-gray-400">{{ $allocation->ledgerEntry->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-3 py-2 text-right text-green-600 dark:text-green-400">{{ number_format($allocation->amount, 2) }}</td>
                                    <td class="px-3 py-2 text-gray-500 dark:text-gray-400">{{ $allocation->ledgerEntry->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if ($sale->returns->isNotEmpty())
            <div>
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Returns</h2>
                <div class="overflow-x-auto print:overflow-visible">
                    <table class="max-sm:whitespace-nowrap w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                            <tr><th class="px-3 py-2 font-medium">Return No.</th><th class="px-3 py-2 font-medium">Status</th><th class="px-3 py-2 font-medium text-right">Refund</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($sale->returns as $return)
                                 <tr>
                                    <td class="px-3 py-2">
                                        <a href="{{ route('pos.returns.show', $return->id) }}" class="text-brand-blue hover:underline">{{ $return->return_no }}</a>
                                    </td>
                                    <td class="px-3 py-2">{{ ucfirst(str_replace('_', ' ', $return->status)) }}</td>
                                    <td class="px-3 py-2 text-right">{{ number_format($return->total_refund_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>