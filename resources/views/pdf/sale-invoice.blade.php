@extends('pdf.layout')
@section('content')
    <div class="doc-title">Invoice — {{ $sale->invoice_no }}</div>
    <div class="doc-subtitle">{{ $sale->sale_date->format('d M Y, h:i A') }}</div>

    <table style="width:100%; margin-bottom:16px;">
        <tr>
            <td style="width:33%; font-size:10px; color:#666;">Customer<br><span style="font-size:11px; color:#000;">{{ $sale->customer->name ?? 'Walk-in' }}</span></td>
            <td style="width:33%; font-size:10px; color:#666;">Cashier<br><span style="font-size:11px; color:#000;">{{ $sale->cashier->name ?? '—' }}</span></td>
            <td style="width:33%; font-size:10px; color:#666;">Payment Method(s)<br><span style="font-size:11px; color:#000;">{{ $sale->accountTransactions->pluck('account.name')->join(', ') ?: 'Credit only' }}</span></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $line)
                <tr>
                    <td>{{ $line->item->name ?? '—' }}</td>
                    <td class="text-right">{{ $line->quantity }}</td>
                    <td class="text-right">{{ number_format($line->unit_price, 2) }}</td>
                    <td class="text-right">{{ number_format($line->discount_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width:260px; margin-left:auto; font-size:11px;">
        <tr><td>Subtotal</td><td class="text-right">{{ number_format($sale->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="text-right">-{{ number_format($sale->discount_amount, 2) }}</td></tr>
        <tr style="font-weight:bold; border-top:1px solid #ddd;"><td>Total</td><td class="text-right">{{ number_format($sale->total_amount, 2) }}</td></tr>
        <tr><td>Paid</td><td class="text-right">{{ number_format($sale->paid_amount, 2) }}</td></tr>
        <tr style="{{ $sale->due_amount > 0 ? 'font-weight:bold; color:#c00;' : '' }}"><td>Due</td><td class="text-right">{{ number_format($sale->due_amount, 2) }}</td></tr>
    </table>
@endsection