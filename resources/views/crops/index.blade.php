@extends('layouts.app')
@section('title', 'Crops')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Crops Planted</h3>
        <div class="toolbar-actions">
            <a href="{{ route('crops.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Record Planting</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('crops.export', ['format' => 'pdf'] + request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('crops.export', ['format' => 'csv'] + request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('crops.index') }}" data-target="#crops-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search crop, variety or field..." aria-label="Search crops" value="{{ request('q') }}">
            <select name="status" class="form-control" aria-label="Status">
                <option value="">All statuses</option>
                @foreach(\App\Models\CropPlanting::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div id="crops-results" data-live-region>@include('crops._table')</div>
    </div>
</div>
@endsection
