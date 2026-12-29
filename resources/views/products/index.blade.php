@extends('layouts.app')
@section('title', 'Products & Stock')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Products</h3>
        <div class="toolbar-actions">
            <a href="{{ route('products.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add Product</a>
            <x-action-menu label="More options">
                <x-menu-link href="{{ route('categories.index') }}" icon="tags">Manage categories</x-menu-link>
                <x-menu-link href="{{ route('products.export', ['format' => 'pdf'] + request()->query()) }}" icon="file-pdf" data-export>Export PDF</x-menu-link>
                <x-menu-link href="{{ route('products.export', ['format' => 'csv'] + request()->query()) }}" icon="file-csv" data-export>Export CSV</x-menu-link>
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-bar" data-live-filters data-url="{{ route('products.index') }}" data-target="#products-results">
            <input type="text" name="q" class="form-control search-box" placeholder="Search products..." aria-label="Search products" value="{{ request('q') }}">
            <select name="category_id" class="form-control" aria-label="Category">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="stock" class="form-control" aria-label="Stock level">
                <option value="">All stock levels</option>
                <option value="low" @selected(request('stock') === 'low')>Low stock only</option>
            </select>
        </div>
        <div id="products-results" data-live-region>@include('products._table')</div>
    </div>
</div>
@endsection
