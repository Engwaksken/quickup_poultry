@extends('layouts.app')
@section('title', 'Income Sources & Loans')

@section('content')
<div class="stats-grid">
    <x-stat icon="landmark" label="Loans received">@money($totals['loan'] ?? 0)</x-stat>
    <x-stat icon="hourglass-half" label="Loans still owed">@money($outstanding)</x-stat>
    <x-stat icon="hand-holding-dollar" label="Grants">@money($totals['grant'] ?? 0)</x-stat>
    <x-stat icon="piggy-bank" label="Owner capital">@money($totals['owner_capital'] ?? 0)</x-stat>
    <x-stat icon="coins" label="Other farm income">@money($totals['other_income'] ?? 0)</x-stat>
</div>
<div class="card">
    <div class="card-header">
        <h3>Income Sources & Loans</h3>
        <div class="toolbar-actions">
            <a href="{{ route('funding.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Record Money In</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('funding.export', ['format' => 'pdf'] + request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('funding.export', ['format' => 'csv'] + request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('funding.index') }}" data-target="#funding-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search lender, purpose or reference..." aria-label="Search income sources" value="{{ request('q') }}">
            <select name="type" class="form-control" aria-label="Type">
                <option value="">All types</option>
                @foreach(\App\Models\FundingSource::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div id="funding-results" data-live-region>@include('funding._table')</div>
    </div>
</div>
@endsection
