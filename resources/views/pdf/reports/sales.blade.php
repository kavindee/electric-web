@extends('pdf.layout')
@section('content')
    <div class="doc-title">Sales Report</div>
    <div class="doc-subtitle">{{ \Illuminate\Support\Carbon::parse($fromDate)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($toDate)->format('d M Y') }}</div>

    <table style="width:100%; margin-bottom:16px; font-size:11px;">
        <tr>
            <td style="width:20%;">Sales<br><b>{{ $summary['count'] }}</b></td>
            <td style="width:20%;">Revenue<br><b>{{ number_format($summary['revenue'], 2) }}</b></td>
            <td style="width:20%;">Discounts<br><b>{{ number_format($summary['discount'], 2) }}</b></td>
            <td style="width:20%;">Paid<br><b>{{ number_format($summary['paid'], 2) }}</b></td>
            <td style="width:20%;">Currently Due<br><b>{{ number_format($summary['due'], 2) }}</b></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Cashier</th>
                <th class="text-right">Total</th>
                <th class="text-right">Paid</th>
                <th class="text-right">Currently Due</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sales as $s)
                <tr>
                    <td>{{ $s->invoice_no }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($s->sale_date)->format('d M Y') }}</td>
                    <td>{{ $s->customer->name ?? 'Walk-in' }}</td>
                    <td>{{ $s->cashier->name ?? '' }}</td>
                    <td class="text-right">{{ number_format($s->total_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($s->paid_amount, 2) }}</td>
                    <td class="text-right">{{ $s->currently_due > 0.01 ? number_format($s->currently_due, 2) : ($s->due_amount > 0 ? 'Paid in full' : number_format(0, 2)) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $s->status)) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection