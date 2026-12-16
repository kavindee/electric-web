<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Day-End {{ $dayEnd->business_date->format('d M Y') }}</title>
    <link rel="icon" type="image/png" href="/icons/favicon-64.png?v=2">
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        /* Heavy font in pure black, same as the sales receipt: thin text breaks up on thermal printers. */
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; font-weight: bold; line-height: 1.35; width: 80mm; margin: 0; padding: 8px 14px; color: #000; }
        .center { text-align: center; }
        .business-name { font-size: 18px; font-weight: 900; }
        .title { font-size: 15px; font-weight: 900; margin-top: 4px; }
        .divider { border-top: 2px dashed #000; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; padding: 2px 0; }
        .big { font-size: 17px; font-weight: 900; }
        .section { font-weight: 900; margin-bottom: 2px; }
        .signature { margin-top: 32px; border-top: 2px solid #000; padding-top: 3px; text-align: center; }
    </style>
</head>
<body onload="setTimeout(function () { window.print(); }, 500)">
    <div class="center">
        <div class="business-name">{{ $companySettings->business_name ?? config('app.name') }}</div>
        <div class="title">DAY-END SUMMARY</div>
    </div>

    <div class="divider"></div>

    <div class="row"><span>Business date:</span><span>{{ $dayEnd->business_date->format('d M Y') }}</span></div>
    <div class="row"><span>Closed:</span><span>{{ $dayEnd->created_at->format('d M Y, h:i A') }}</span></div>
    <div class="row"><span>Cashier:</span><span>{{ $dayEnd->cashier->name ?? '—' }}</span></div>

    <div class="divider"></div>

    <div class="row big"><span>Sales count</span><span>{{ $summary['count'] }}</span></div>
    <div class="row big"><span>Total sales</span><span>{{ number_format($summary['total'], 2) }}</span></div>
    @foreach ($summary['payments'] as $account => $amount)
        <div class="row"><span>{{ $account }}</span><span>{{ number_format($amount, 2) }}</span></div>
    @endforeach
    @if ($summary['credit'] > 0)
        <div class="row"><span>On credit</span><span>{{ number_format($summary['credit'], 2) }}</span></div>
    @endif

    <div class="divider"></div>

    <div class="section">CASH IN DRAWER</div>
    <div class="row"><span>Opening float</span><span>{{ number_format($dayEnd->opening_float, 2) }}</span></div>
    @foreach ($lines as $label => $amount)
        <div class="row"><span>{{ $label }}</span><span>{{ $amount < 0 ? '-' : '+' }}{{ number_format(abs($amount), 2) }}</span></div>
    @endforeach
    <div class="row big"><span>Expected cash</span><span>{{ number_format($dayEnd->expected_cash, 2) }}</span></div>
    <div class="row"><span>Counted cash</span><span>{{ number_format($dayEnd->actual_counted_cash, 2) }}</span></div>
    <div class="row"><span>Difference</span><span>{{ $dayEnd->variance > 0 ? '+' : '' }}{{ number_format($dayEnd->variance, 2) }}</span></div>

    @if ($dayEnd->note)
        <div class="divider"></div>
        <div>Note: {{ $dayEnd->note }}</div>
    @endif

    <div class="signature">Signature</div>
</body>
</html>
