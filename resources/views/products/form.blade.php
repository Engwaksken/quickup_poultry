@extends('layouts.app')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')

@section('content')
<div class="card form-card">
    <div class="card-header"><h3>{{ $product->exists ? 'Edit '.$product->name : 'Add Product' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
            @csrf
            @if($product->exists) @method('PUT') @endif
            <div class="grid-2">
                <x-field name="name" label="Product name" :value="$product->name" required maxlength="120" placeholder="e.g. Eggs" />
                <x-select name="category_id" label="Category" :options="$categories" :value="$product->category_id" placeholder="Choose a category" required />
            </div>
            <div class="grid-3">
                <x-field name="unit" label="Sold per" :value="$product->unit" required maxlength="30" :options="\App\Models\Product::UNITS" hint="Tray, kg, bunch, bundle..." />
                <x-field name="unit_price" label="Price per unit (UGX)" type="number" step="0.01" min="0" :value="$product->unit_price" required hint="Can be changed on each sale." />
                <x-field name="low_stock_level" label="Warn when stock falls to" type="number" step="0.01" min="0" :value="$product->low_stock_level" hint="0 for no warning." />
            </div>
            <x-field name="description" label="Description" type="textarea" :value="$product->description" />
            <x-select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive (hidden from new sales)']" :value="$product->status" required />
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('products.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
