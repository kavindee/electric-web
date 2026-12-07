@extends('pdf.layout')
@section('content')
    <div class="doc-title">Customer Dues Report</div>
    <div class="doc-subtitle">As of {{ now()->format('d M Y') }}</div>

    <table style="width:280px; margin-bottom:16px; font-size:11px;">
        <tr style="font-weight:bold;"><td>Total Outstanding</td><td class="text-right">{{ number_format($totalOutstanding, 2) }}</td></tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Customer</th>
                <th>Phone</th>
                <th>Last Activity</th>
                <th class="text-right">Amount Owed</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($customers as $c)
                <tr>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->phone ?: '—' }}</td>
                    <td>{{ $c->last_activity ? \Illuminate\Support\Carbon::parse($c->last_activity)->format('d M Y') : '—' }}</td>
                    <td class="text-right">{{ number_format($c->dues_balance, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection