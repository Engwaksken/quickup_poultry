@extends('layouts.app')
@section('title', 'Sales')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Sales</h3>
        <div class="toolbar-actions">
            <a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> New Sale Invoice</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('sales.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('sales.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('sales.index') }}" data-target="#sales-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search invoice / member..." value="{{ request('q') }}">
            <select name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="unpaid" @selected(request('status') == 'unpaid')>Unpaid</option>
                <option value="partial" @selected(request('status') == 'partial')>Partial</option>
                <option value="paid" @selected(request('status') == 'paid')>Paid</option>
            </select>
        </div>

        <div id="sales-results" data-live-region>
            @include('sales._table', ['sales' => $sales])
        </div>
    </div>
</div>
@endsection
