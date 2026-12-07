@extends('pdf.layout')
@section('content')
    <div class="doc-title">Statement of Account</div>
    <div class="doc-subtitle">{{ $customer->name }} — as of {{ now()->format('d M Y') }}</div>

    <table style="width:280px; margin-bottom:16px; font-size:11px;">
        <tr><td>Phone</td><td class="text-right">{{ $customer->phone ?: '—' }}</td></tr>
        @if ($customer->address)
            <tr><td style="vertical-align:top;">Address</td><td class="text-right">{{ $customer->address }}</td></tr>
        @endif
        <tr style="font-weight:bold; border-top:1px solid #ddd;"><td>Current Balance Owed</td><td class="text-right">{{ number_format($customer->dues_balance, 2) }}</td></tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th class="text-right">Amount</th>
                <th class="text-right">Balance After</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($ledgerEntries as $entry)
                <tr>
                    <td>{{ $entry->created_at->format('d M Y, h:i A') }}</td>
                    <td>{{ $entry->entry_type === 'debit' ? 'Owed' : 'Paid' }}</td>
                    <td class="text-right">{{ $entry->entry_type === 'debit' ? '+' : '-' }}{{ number_format($entry->amount, 2) }}</td>
                    <td class="text-right">{{ number_format($entry->balance_after, 2) }}</td>
                    <td>{{ $entry->note ?: '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection