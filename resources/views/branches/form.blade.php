@extends('layouts.app')
@section('title', $branch->exists ? 'Edit Branch' : 'Add Branch')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $branch->exists ? 'Edit Branch' : 'Add Branch' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $branch->exists ? route('branches.update', $branch) : route('branches.store') }}">
            @csrf
            @if($branch->exists) @method('PUT') @endif

            <div class="form-group">
                <label>Name *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $branch->name) }}" required>
            </div>
            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location" class="form-control" value="{{ old('location', $branch->location) }}">
            </div>
            <div class="form-group">
                <label>Manager Name</label>
                <input type="text" name="manager_name" class="form-control" value="{{ old('manager_name', $branch->manager_name) }}">
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $branch->phone) }}">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="active" @selected(old('status', $branch->status) == 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $branch->status) == 'inactive')>Inactive</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('branches.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
