@extends('layouts.app')
@section('title', 'Investments')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Investments</h3>
        <div class="toolbar-actions">
            <a href="{{ route('investments.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Record Investment</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('investments.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('investments.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('investments.index') }}" data-target="#investments-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search investor name / contact..." value="{{ request('q') }}">
        </div>

        <div id="investments-results" data-live-region>
            @include('investments._table', ['investments' => $investments])
        </div>
    </div>
</div>
@endsection
