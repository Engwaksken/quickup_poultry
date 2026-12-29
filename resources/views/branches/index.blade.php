@extends('layouts.app')
@section('title', 'Branches')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Branches</h3>
        <div class="toolbar-actions">
            <a href="{{ route('branches.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Branch</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('branches.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('branches.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('branches.index') }}" data-target="#branches-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search branches..." value="{{ request('q') }}">
        </div>

        <div id="branches-results" data-live-region>
            @include('branches._table', ['branches' => $branches])
        </div>
    </div>
</div>
@endsection
