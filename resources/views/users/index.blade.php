@extends('layouts.app')
@section('title', 'Users')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>System Users</h3>
        <div class="toolbar-actions">
            <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add User</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('users.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('users.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('users.index') }}" data-target="#users-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search name / email..." value="{{ request('q') }}">
        </div>

        <div id="users-results" data-live-region>
            @include('users._table', ['users' => $users])
        </div>
    </div>
</div>
@endsection
