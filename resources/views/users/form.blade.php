@extends('layouts.app')
@section('title', $user->exists ? 'Edit User' : 'Add User')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $user->exists ? 'Edit User' : 'Add User' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf
            @if($user->exists) @method('PUT') @endif

            <div class="grid-2">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Password {{ $user->exists ? '(leave blank to keep unchanged)' : '*' }}</label>
                    <input type="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }}>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" class="form-control" required>
                        @foreach(['admin','branch_manager','field_officer','accountant','member'] as $role)
                            <option value="{{ $role }}" @selected(old('role', $user->role) == $role)>{{ ucfirst(str_replace('_',' ',$role)) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $user->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active" @selected(old('status', $user->status) == 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $user->status) == 'inactive')>Inactive</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('users.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
