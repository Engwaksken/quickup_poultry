@extends('layouts.app')
@section('title', 'Expenses')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Expenses</h3>
        <div class="toolbar-actions">
            <a href="{{ route('expenses.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Record Expense</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('expenses.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('expenses.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('expenses.index') }}" data-target="#expenses-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search description / category..." value="{{ request('q') }}">
        </div>

        <div id="expenses-results" data-live-region>
            @include('expenses._table', ['expenses' => $expenses])
        </div>
    </div>
</div>
@endsection
