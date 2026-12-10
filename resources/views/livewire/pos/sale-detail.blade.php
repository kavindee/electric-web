<div>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6 print:hidden">
        <a href="{{ route('pos.sales.index') }}" class="text-sm text-brand-blue hover:underline">← Back to Sales</a>
        <div class="flex gap-3 flex-wrap">
            <a href="{{ route('pos.sales.receipt', $sale) }}" target="_blank" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">Print Receipt</a>
            <a href="{{ route('pos.sales.invoice', $sale) }}" target="_blank" class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">A4 Invoice</a>
            @can('initiate return')
                @if ($sale->status !== 'returned')
                    <a href="{{ route('pos.returns.create', $sale->id) }}" class="px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">Initiate Return</a>
                @endif
            @endcan
        </div>
    </div>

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
            <span class="inline-flex items-center text-xs font-medium px-3 py-1.5 rounded-full {{ $statusStyles[$sale->status] ?? '' }}">
                {{ ucfirst(str_replace('_', ' ', $sale->status)) }}
            </span>
        </div>

        <div class="grid grid-cols-3 gap-4 mb-6 text-sm">
            <div><p class="text-gray-500 dark:text-gray-400">Customer</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $sale->customer->name ?? 'Walk-in' }}</p></div>
            <div><p class="text-gray-500 dark:text-gray-400">Cashier</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $sale->cashier->name ?? '—' }}</p></div>
            <div><p class="text-gray-500 dark:text-gray-400">Payment Method(s)</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $sale->accountTransactions->pluck('account.name')->join(', ') ?: 'Credit only' }}</p></div>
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