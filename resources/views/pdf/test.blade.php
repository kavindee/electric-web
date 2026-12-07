@extends('pdf.layout')
@section('content')
    <div class="doc-title">Test Document</div>
    <div class="doc-subtitle">Confirming the letterhead renders correctly</div>
    <table class="data-table">
        <thead><tr><th>Column A</th><th class="text-right">Column B</th></tr></thead>
        <tbody><tr><td>Sample row</td><td class="text-right">123.45</td></tr></tbody>
    </table>
@endsection