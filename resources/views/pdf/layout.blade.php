<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 25px 30px;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1a1a1a;
        }
        .letterhead {
            display: table;
            width: 100%;
            border-bottom: 2px solid #1E5FD9;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .letterhead-logo {
            display: table-cell;
            width: 60px;
            vertical-align: middle;
        }
        .letterhead-logo img {
            height: 45px;
        }
        .letterhead-info {
            display: table-cell;
            vertical-align: middle;
            padding-left: 12px;
        }
        .letterhead-info .business-name {
            font-size: 16px;
            font-weight: bold;
            color: #1E5FD9;
        }
        .letterhead-info .business-details {
            font-size: 9px;
            color: #555;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .doc-subtitle {
            font-size: 10px;
            color: #666;
            margin-bottom: 16px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.data-table th {
            background: #f3f4f6;
            text-align: left;
            padding: 6px 8px;
            font-size: 9px;
            text-transform: uppercase;
            color: #666;
            border-bottom: 1px solid #ddd;
        }
        table.data-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #eee;
        }
        table.data-table .text-right {
            text-align: right;
        }
        .footer {
            position: fixed;
            bottom: -15px;
            left: 0;
            right: 0;
            font-size: 8px;
            color: #999;
            text-align: center;
            border-top: 1px solid #eee;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="letterhead">
        <div class="letterhead-logo">
            @if ($companySettings?->logo_path)
                <img src="{{ public_path('storage/' . $companySettings->logo_path) }}">
            @endif
        </div>
        <div class="letterhead-info">
            <div class="business-name">{{ $companySettings->business_name ?? 'PS Auto Care' }}</div>
            <div class="business-details">
                {{ $companySettings->address ?? '' }}
                @if ($companySettings?->phone) &bull; {{ $companySettings->phone }} @endif
                @if ($companySettings?->tax_registration_no) &bull; Tax Reg: {{ $companySettings->tax_registration_no }} @endif
            </div>
        </div>
    </div>

    @yield('content')

    <div class="footer">
        Generated on {{ now()->format('d M Y, h:i A') }} by {{ auth()->user()->name ?? 'System' }} &bull; {{ $companySettings->business_name ?? 'PS Auto Care' }}
    </div>
</body>
</html>