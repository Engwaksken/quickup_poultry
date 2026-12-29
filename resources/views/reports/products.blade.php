@extends('layouts.app')
@section('title', 'Sales by Product')

@section('content')
@php $query = array_filter(['from' => $from, 'to' => $to, 'category_id' => request('category_id')]); @endphp
<div class="card">
    <div class="card-header">
        <h3>Sales by Product</h3>
        <x-action-menu label="More options">
            <x-menu-link href="{{ route('reports.products.export', ['format' => 'pdf'] + $query) }}" icon="file-pdf">Export PDF</x-menu-link>
            <x-menu-link href="{{ route('reports.products.export', ['format' => 'csv'] + $query) }}" icon="file-csv">Export CSV</x-menu-link>
        </x-action-menu>
    </div>
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <label>From <input type="date" name="from" class="form-control" value="{{ $from }}"></label>
            <label>To <input type="date" name="to" class="form-control" value="{{ $to }}"></label>
            <label>Category
                <select name="category_id" class="form-control">
                    <option value="">All</option>
                    @foreach($categories as $id => $name)
                        <option value="{{ $id }}" @selected(request('category_id') == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn-primary">Apply</button>
        </form>
        <table class="table">
            <thead><tr><th>Product</th><th>Category</th><th class="num">Quantity sold</th><th class="num">Invoices</th><th class="num">Sales</th><th class="num">Share</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>@if($row->product_id)<a href="{{ route('products.show', $row->product_id) }}">{{ $row->name }}</a>@else{{ $row->name }}@endif</td>
                    <td>{{ $row->category }}</td>
                    <td class="num">@qty($row->quantity) {{ $row->unit }}</td>
                    <td class="num">{{ $row->invoices }}</td>
                    <td class="num">@money($row->revenue)</td>
                    <td class="num">{{ $total > 0 ? round($row->revenue / $total * 100) : 0 }}%</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">Nothing was sold in this period.</td></tr>
            @endforelse
            </tbody>
            @if($rows->isNotEmpty())
                <tfoot><tr><td colspan="4">Total</td><td class="num">@money($total)</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
