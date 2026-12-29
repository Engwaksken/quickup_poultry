@extends('layouts.app')
@section('title', $category->exists ? 'Edit Category' : 'Add Category')

@section('content')
<div class="card form-card">
    <div class="card-header"><h3>{{ $category->exists ? 'Edit '.$category->name : 'Add Category' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
            @csrf
            @if($category->exists) @method('PUT') @endif
            <x-field name="name" label="Name" :value="$category->name" required maxlength="100" placeholder="e.g. Fruits" />
            <x-field name="description" label="Description" :value="$category->description" maxlength="255" />
            <div class="grid-2">
                <x-select name="income_account_code" label="Record sales under" :options="\App\Models\ProductCategory::INCOME_ACCOUNTS" :value="$category->income_account_code" required hint="The ledger account these sales are added to." />
                <x-select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$category->status" required />
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('categories.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
