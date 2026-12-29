@extends('layouts.app')
@section('title', 'Birds')

@section('content')
<div class="stats-grid">
    @foreach(['active','sold','donated','dead','returned','reassigned'] as $st)
        <div class="stat-card"><i class="fa-solid fa-dove"></i><div><span class="stat-value">{{ $statusCounts[$st] ?? 0 }}</span><span class="stat-label">{{ ucfirst($st) }}</span></div></div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">
        <h3>Birds</h3>
        <div class="toolbar-actions">
            <a href="{{ route('birds.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Bird</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('birds.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('birds.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('birds.index') }}" data-target="#birds-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search tag number..." value="{{ request('q') }}">
            <select name="status" class="form-control">
                <option value="">All Status</option>
                @foreach(['active','sold','donated','dead','returned','reassigned'] as $st)
                    <option value="{{ $st }}" @selected(request('status') == $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
            <select name="branch_id" class="form-control">
                <option value="">All Branches</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>

        <div id="birds-results" data-live-region>
            @include('birds._table', ['birds' => $birds])
        </div>
    </div>
</div>
@endsection
