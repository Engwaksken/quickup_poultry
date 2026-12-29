@extends('layouts.app')
@section('title', 'General Ledger')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>General Ledger</h3>
        <div class="toolbar-actions">
            <a href="{{ route('reports.index', ['from'=>$from,'to'=>$to]) }}" class="btn btn-secondary">Back to Reports</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('reports.ledger.export.pdf', array_merge(request()->query(), ['from'=>$from,'to'=>$to])) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('reports.ledger.export.csv', array_merge(request()->query(), ['from'=>$from,'to'=>$to])) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('reports.ledger') }}" data-target="#ledger-results">
            <input type="hidden" name="from" value="{{ $from }}">
            <input type="hidden" name="to" value="{{ $to }}">
            <input type="text" name="q" class="form-control search-box" placeholder="Search reference / description / source..." value="{{ request('q') }}">
        </div>

        <div id="ledger-results" data-live-region>
            @include('reports._ledger_table', ['entries' => $entries])
        </div>
    </div>
</div>
@endsection
