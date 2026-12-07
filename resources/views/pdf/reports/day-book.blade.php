@extends('pdf.layout')
@section('content')
    <div class="doc-title">Day Book</div>
    <div class="doc-subtitle">{{ \Illuminate\Support\Carbon::parse($fromDate)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($toDate)->format('d M Y') }}</div>

    <table style="width:280px; margin-bottom:16px; font-size:11px;">
        <tr><td>Total In</td><td class="text-right">{{ number_format($totalIn, 2) }}</td></tr>
        <tr><td>Total Out</td><td class="text-right">{{ number_format($totalOut, 2) }}</td></tr>
        <tr style="font-weight:bold; border-top:1px solid #ddd;"><td>Net</td><td class="text-right">{{ number_format($totalIn - $totalOut, 2) }}</td></tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Account</th>
                <th>Direction</th>
                <th class="text-right">Amount</th>
                <th>Source</th>
                <th>By</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transactions as $t)
                <tr>
                    <td>{{ $t->created_at->format('d M Y, h:i A') }}</td>
                    <td>{{ $t->account->name }}</td>
                    <td>{{ ucfirst($t->direction) }}</td>
                    <td class="text-right">{{ number_format($t->amount, 2) }}</td>
                    <td>{{ $t->description ?: $t->transactionable_type }}</td>
                    <td>{{ $t->createdBy->name ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection