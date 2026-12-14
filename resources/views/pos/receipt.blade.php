<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $sale->invoice_no }}</title>
    <link rel="icon" type="image/png" href="/icons/favicon-64.png?v=2">
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            width: 80mm;
            margin: 0;
            padding: 8px 10px;
            color: #000;
        }
        .center {
            text-align: center;
        }
        .logo {
            height: 90px;
            max-width: 100%;
            object-fit: contain;
            margin-bottom: 4px;
        }
        .business-name {
            font-size: 16px;
            font-weight: bold;
        }
        .business-details {
            font-size: 10px;
            margin-top: 2px;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin: 6px 0;
        }
        th {
            text-align: left;
            border-bottom: 1px solid #000;
            padding-bottom: 3px;
            font-size: 10px;
        }
        td {
            padding: 3px 0;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .totals .row {
            padding: 1px 0;
        }
        .grand-total {
            font-weight: bold;
            font-size: 14px;
        }
        .footer {
            margin-top: 10px;
            font-size: 10px;
        }
    </style>
</head>
<body onload="setTimeout(function () { window.print(); }, 500)">
    <div class="center">
        @if ($companySettings?->receipt_logo_path)
            <img src="{{ Storage::url($companySettings->receipt_logo_path) }}" class="logo">
        @elseif ($companySettings?->logo_path)
            <img src="{{ Storage::url($companySettings->logo_path) }}" class="logo">
        @endif
        <div class="business-name">{{ $companySettings->business_name ?? 'PS Auto Care' }}</div>
        <div class="business-details">
            {{ $companySettings->address ?? '' }}<br>
            @if ($companySettings?->phone) Tel: {{ $companySettings->phone }} @endif
            @if ($companySettings?->tax_registration_no) <br>Tax Reg: {{ $companySettings->tax_registration_no }} @endif
        </div>
    </div>

    <div class="divider"></div>

    <div class="row"><span>Invoice:</span><span>{{ $sale->invoice_no }}</span></div>
    <div class="row"><span>Date:</span><span>{{ $sale->sale_date->format('d M Y, h:i A') }}</span></div>
    <div class="row"><span>Cashier:</span><span>{{ $sale->cashier->name }}</span></div>
    @if ($sale->customer)
        <div class="row"><span>Customer:</span><span>{{ $sale->customer->name }}</span></div>
    @endif

    <div class="divider"></div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $line)
                <tr>
                    <td>{{ $line->item->name ?? 'Item' }}</td>
                    <td class="text-right">{{ $line->quantity }}</td>
                    <td class="text-right">{{ number_format($line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="divider"></div>

    <div class="totals">
        <div class="row"><span>Subtotal</span><span>{{ number_format($sale->subtotal, 2) }}</span></div>
        @if ($sale->discount_amount > 0)
            <div class="row"><span>Discount</span><span>-{{ number_format($sale->discount_amount, 2) }}</span></div>
        @endif
        <div class="row grand-total"><span>TOTAL</span><span>{{ number_format($sale->total_amount, 2) }}</span></div>
    </div>

    <div class="divider"></div>

    <div class="totals">
        @foreach ($sale->accountTransactions as $t)
            <div class="row"><span>{{ $t->account->name }}</span><span>{{ number_format($t->amount, 2) }}</span></div>
        @endforeach
        @if ($sale->due_amount > 0)
            <div class="row"><span>Due (Credit)</span><span>{{ number_format($sale->due_amount, 2) }}</span></div>
        @endif
    </div>

    <div class="divider"></div>

    <div class="center footer">
        Thank you for your business!<br>
        {{ $companySettings->business_name ?? 'PS Auto Care' }}
    </div>
</body>
</html>