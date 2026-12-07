@extends('pdf.layout')
@section('content')
    <div class="doc-title">Goods Received Note — {{ $grn->grn_no }}</div>
    <div class="doc-subtitle">{{ \Illuminate\Support\Carbon::parse($grn->received_date)->format('d M Y') }}</div>

    <table style="width:100%; margin-bottom:16px;">
        <tr>
            <td style="width:33%; font-size:10px; color:#666;">Supplier<br><span style="font-size:11px; color:#000;">{{ $grn->supplier->name ?? '—' }}</span></td>
            <td style="width:33%; font-size:10px; color:#666;">Payment Status<br><span style="font-size:11px; color:#000;">{{ ucfirst($grn->payment_status) }}</span></td>
            <td style="width:33%; font-size:10px; color:#666;">Received By<br><span style="font-size:11px; color:#000;">{{ $grn->receivedBy->name ?? '—' }}</span></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Cost Price</th>
                <th class="text-right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($grn->items as $line)
                <tr>
                    <td>{{ $line->item->name ?? '—' }}</td>
                    <td class="text-right">{{ $line->quantity }}</td>
                    <td class="text-right">{{ number_format($line->cost_price, 2) }}</td>
                    <td class="text-right">{{ number_format($line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width:260px; margin-left:auto; font-size:11px;">
        <tr style="font-weight:bold; border-top:1px solid #ddd;"><td>Total Amount</td><td class="text-right">{{ number_format($grn->total_amount, 2) }}</td></tr>
        <tr><td>Paid Amount</td><td class="text-right">{{ number_format($grn->paid_amount, 2) }}</td></tr>
        <tr style="{{ $grn->due_amount > 0 ? 'font-weight:bold; color:#c00;' : '' }}"><td>Due Amount</td><td class="text-right">{{ number_format($grn->due_amount, 2) }}</td></tr>
    </table>

    @if ($grn->note)
        <div style="margin-top:16px; font-size:10px; color:#666;">
            <strong>Note:</strong> {{ $grn->note }}
        </div>
    @endif
@endsection