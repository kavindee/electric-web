@extends('pdf.layout')
@section('content')
    <div class="doc-title">Profit Summary</div>
    <div class="doc-subtitle">{{ \Illuminate\Support\Carbon::parse($fromDate)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($toDate)->format('d M Y') }}</div>

    @if ($summary['untrackedLines'] > 0)
        <p style="font-size:10px; color:#b45309; margin-bottom:10px;">
            {{ $summary['untrackedLines'] }} sale line(s) have no recorded cost price and are excluded from the cost calculation below.
        </p>
    @endif

    <table style="width:100%; margin-bottom:16px; font-size:11px;">
        <tr>
            <td style="width:25%;">Revenue<br><b>{{ number_format($summary['revenue'], 2) }}</b></td>
            <td style="width:25%;">Cost of Goods<br><b>{{ number_format($summary['cogs'], 2) }}</b></td>
            <td style="width:25%;">Gross Profit<br><b>{{ number_format($summary['profit'], 2) }}</b></td>
            <td style="width:25%;">Margin<br><b>{{ $summary['margin'] }}%</b></td>
        </tr>
    </table>
@endsection