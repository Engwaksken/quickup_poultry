@extends('layouts.app')
@section('title', 'Farm Assets')

@section('content')
<div class="stats-grid">
    <x-stat icon="tractor" label="Assets owned">{{ $totals['count'] }}</x-stat>
    <x-stat icon="receipt" label="What they cost">@money($totals['cost'])</x-stat>
    <x-stat icon="scale-balanced" label="Value now">@money($totals['value'])</x-stat>
</div>
<div class="card">
    <div class="card-header">
        <h3>Farm Assets</h3>
        <div class="toolbar-actions">
            <a href="{{ route('assets.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Asset</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('assets.export', ['format' => 'pdf'] + request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('assets.export', ['format' => 'csv'] + request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('assets.index') }}" data-target="#assets-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search asset, location or supplier..." aria-label="Search assets" value="{{ request('q') }}">
            <select name="category" class="form-control" aria-label="Category">
                <option value="">All categories</option>
                @foreach(\App\Models\FarmAsset::CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="form-control" aria-label="Status">
                <option value="">All statuses</option>
                @foreach(\App\Models\FarmAsset::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div id="assets-results" data-live-region>@include('assets._table')</div>
    </div>
</div>
@endsection
