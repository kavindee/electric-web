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
        /* Thermal printers only print solid dots: thin or small letters break up,
           so everything here is a heavy font in pure black. */
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            font-weight: bold;
            line-height: 1.35;
            width: 80mm;
            margin: 0;
            padding: 8px 14px;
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
            font-size: 18px;
            font-weight: 900;
        }
        .business-details {
            font-size: 12px;
            margin-top: 2px;
        }
        .divider {
            border-top: 2px dashed #000;
            margin: 8px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
        }
        th {
            text-align: left;
            border-bottom: 2px solid #000;
            padding-bottom: 3px;
        }
        td {
            padding: 1px 0;
            vertical-align: top;
        }
        th + th, td + td {
            padding-left: 8px;
            white-space: nowrap;
        }
        .item-name {
            padding-top: 5px;
        }
        .item-qty {
            padding-left: 8px;
        }
        .saved {
            margin-top: 8px;
            font-size: 14px;
            font-weight: 900;
        }
        .text-right {
            text-align: right;
        }
        .totals .row {
            padding: 2px 0;
        }
        .totals .grand-total {
            font-weight: 900;
            font-size: 17px;
        }
        .footer {
            margin-top: 10px;
            font-size: 12px;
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
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $line)
                {{-- Full price: the discount is shown once, below the subtotal. --}}
                <tr>
                    <td colspan="2" class="item-name">{{ $line->item->name ?? 'Item' }}</td>
                </tr>
                <tr>
                    <td class="item-qty">{{ $line->quantity }} x {{ number_format($line->unit_price, 2) }}</td>
                    <td class="text-right">{{ number_format($line->quantity * $line->unit_price, 2) }}</td>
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

    @if ($sale->discount_amount > 0)
        <div class="center saved">You saved {{ $companySettings->currency_symbol ?? 'Rs.' }} {{ number_format($sale->discount_amount, 2) }}</div>
    @endif

    <div class="center footer">
        Thank you for your business!<br>
        {{ $companySettings->business_name ?? 'PS Auto Care' }}
    </div>
</body>
</html>