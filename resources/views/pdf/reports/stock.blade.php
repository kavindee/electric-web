@extends('pdf.layout')
@section('content')
    <div class="doc-title">Stock Report</div>
    <div class="doc-subtitle">As of {{ now()->format('d M Y') }}</div>

    <table style="width:100%; margin-bottom:16px; font-size:11px;">
        <tr>
            <td style="width:25%;">Items<br><b>{{ $summary['itemCount'] }}</b></td>
            <td style="width:25%;">Total Units<br><b>{{ number_format($summary['totalUnits']) }}</b></td>
            <td style="width:25%;">Valuation<br><b>{{ number_format($summary['totalValuation'], 2) }}</b></td>
            <td style="width:25%;">Low Stock<br><b>{{ $summary['lowStockCount'] }}</b></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Unit</th>
                <th class="text-right">Stock</th>
                <th class="text-right">Reorder At</th>
                <th class="text-right">Cost Price</th>
                <th class="text-right">Valuation</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->category->name ?? '' }}</td>
                    <td>{{ $item->unit->short_code ?? '' }}</td>
                    <td class="text-right">{{ $item->current_stock }}</td>
                    <td class="text-right">{{ $item->reorder_level }}</td>
                    <td class="text-right">{{ number_format($item->cost_price, 2) }}</td>
                    <td class="text-right">{{ number_format($item->current_stock * $item->cost_price, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection