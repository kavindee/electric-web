<div>
    <div class="flex-wrap gap-3 flex items-center justify-between mb-6 print:hidden">
        <a href="{{ route('purchasing.grn.index') }}" class="text-sm text-brand-blue hover:underline">← Back to GRN List</a>
        <a href="{{ route('purchasing.grn.pdf', $grn) }}" target="_blank" class="px-4 py-2 bg-brand-blue text-white text-sm font-medium rounded-lg hover:bg-brand-blue/90">Print PDF</a>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="flex-wrap gap-3 flex justify-between items-start mb-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $grn->grn_no }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $grn->received_date->format('d M Y') }}</p>
            </div>
            @php
                $statusStyles = [
                    'paid' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400',
                    'credit' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
                    'partial' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-400',
                ];
            @endphp
            <span class="inline-flex items-center text-xs font-medium px-3 py-1.5 rounded-full {{ $statusStyles[$grn->payment_status] }}">
                {{ ucfirst($grn->payment_status) }}
            </span>
        </div>

        <div class="grid grid-cols-3 gap-4 mb-6 text-sm">
            <div><p class="text-gray-500 dark:text-gray-400">Supplier</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $grn->supplier->name }}</p></div>
            <div><p class="text-gray-500 dark:text-gray-400">Received By</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $grn->receivedBy->name ?? '—' }}</p></div>
            <div><p class="text-gray-500 dark:text-gray-400">Note</p><p class="font-medium text-gray-900 dark:text-gray-100">{{ $grn->note ?: '—' }}</p></div>
        </div>

        <div class="overflow-x-auto print:overflow-visible">
            <table class="max-sm:whitespace-nowrap w-full text-sm mb-6">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-left text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-2 font-medium">Item</th>
                        <th class="px-3 py-2 font-medium text-right">Qty</th>
                        <th class="px-3 py-2 font-medium text-right">Cost Price</th>
                        <th class="px-3 py-2 font-medium text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($grn->items as $line)
                        <tr>
                            <td class="px-3 py-2 text-gray-900 dark:text-gray-100">{{ $line->item->name ?? '—' }}</td>
                            <td class="px-3 py-2 text-right">{{ $line->quantity }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($line->cost_price, 2) }}</td>
                            <td class="px-3 py-2 text-right">{{ number_format($line->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end mb-6">
            <div class="w-64 space-y-1 text-sm">
                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Total</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($grn->total_amount, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Paid at receipt</span><span class="font-medium text-gray-900 dark:text-gray-100">{{ number_format($grn->paid_amount, 2) }}</span></div>

                @if ($grn->due_amount > 0)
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
                    <div class="flex justify-between pt-1 border-t border-gray-100 dark:border-gray-700"><span class="text-gray-500 dark:text-gray-400">Due</span><span class="font-semibold text-gray-900 dark:text-gray-100">0.00</span></div>
                @endif
            </div>
        </div>

        @if ($grn->paymentAllocations->isNotEmpty())
            <div>
                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Payments Applied to This GRN</h2>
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
                            @foreach ($grn->paymentAllocations as $allocation)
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
    </div>
</div>