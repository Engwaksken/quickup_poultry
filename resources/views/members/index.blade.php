@extends('layouts.app')
@section('title', 'Members')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Members</h3>
        <div class="toolbar-actions">
            <a href="{{ route('members.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Register Member</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('members.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('members.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('members.index') }}" data-target="#members-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search name / number / phone..." value="{{ request('q') }}">
            <select name="branch_id" class="form-control">
                <option value="">All Branches</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>

        <div id="members-results" data-live-region>
            @include('members._table', ['members' => $members])
        </div>
    </div>
</div>
@endsection
