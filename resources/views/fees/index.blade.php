@extends('layouts.app')
@section('title', 'Fees')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3>Membership Fees</h3>
            <div class="toolbar-actions">
                <a href="{{ route('fees.membership.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Record</a>
                <x-action-menu label="More options">
                    <x-menu-link href="{{ route('fees.membership.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                    <x-menu-link href="{{ route('fees.membership.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
                </x-action-menu>
            </div>
        </div>
        <div class="card-body">
            <div class="filter-bar" data-live-filters data-url="{{ route('fees.membership.list') }}" data-target="#membership-fees-results">
                <input type="text" name="mf_q" class="form-control search-box" placeholder="Search member name..." value="{{ request('mf_q') }}">
            </div>

            <div id="membership-fees-results" data-live-region>
                @include('fees._membership_table', ['membershipFees' => $membershipFees])
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Grazing Fees</h3>
            <div class="toolbar-actions">
                <a href="{{ route('fees.grazing.create') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Record</a>
                <x-action-menu label="More options">
                    <x-menu-link href="{{ route('fees.grazing.export.pdf', request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                    <x-menu-link href="{{ route('fees.grazing.export.csv', request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
                </x-action-menu>
            </div>
        </div>
        <div class="card-body">
            <div class="filter-bar" data-live-filters data-url="{{ route('fees.grazing.list') }}" data-target="#grazing-fees-results">
                <input type="text" name="gf_q" class="form-control search-box" placeholder="Search member / bird tag..." value="{{ request('gf_q') }}">
            </div>

            <div id="grazing-fees-results" data-live-region>
                @include('fees._grazing_table', ['grazingFees' => $grazingFees])
            </div>
        </div>
    </div>
</div>
@endsection
