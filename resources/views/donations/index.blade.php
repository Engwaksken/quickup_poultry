@extends('layouts.app')
@section('title', 'Donations')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Donations</h3>
        <div class="toolbar-actions">
            <a href="{{ route('donations.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Record Donation</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('donations.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('donations.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('donations.index') }}" data-target="#donations-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search donor name / contact..." value="{{ request('q') }}">
        </div>

        <div id="donations-results" data-live-region>
            @include('donations._table', ['donations' => $donations])
        </div>
    </div>
</div>
@endsection
