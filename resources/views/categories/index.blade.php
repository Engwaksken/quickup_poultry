@extends('layouts.app')
@section('title', 'Product Categories')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Product Categories</h3>
        <div class="toolbar-actions">
            <a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Category</a>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('categories.index') }}" data-target="#categories-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search categories..." aria-label="Search categories" value="{{ request('q') }}">
        </div>
        <div id="categories-results" data-live-region>@include('categories._table')</div>
    </div>
</div>
@endsection
