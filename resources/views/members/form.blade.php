@extends('layouts.app')
@section('title', $member->exists ? 'Edit Member' : 'Register Member')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $member->exists ? 'Edit Member' : 'Register Member' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $member->exists ? route('members.update', $member) : route('members.store') }}">
            @csrf
            @if($member->exists) @method('PUT') @endif

            <div class="grid-2">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $member->name) }}" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $member->phone) }}">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $member->email) }}">
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $member->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Address</label>
                <textarea name="address" class="form-control">{{ old('address', $member->address) }}</textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Joined Date</label>
                    <input type="date" name="joined_date" class="form-control" value="{{ old('joined_date', optional($member->joined_date)->format('Y-m-d')) }}">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active" @selected(old('status', $member->status) == 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $member->status) == 'inactive')>Inactive</option>
                    </select>
                </div>
            </div>

            @if($member->exists)
                <div class="form-group form-check">
                    <label><input type="checkbox" name="membership_fee_paid" value="1" @checked($member->membership_fee_paid)> Membership fee paid</label>
                </div>
            @else
                <div class="form-group form-check">
                    <label><input type="checkbox" name="create_login" value="1"> Create a login account for this member (requires email)</label>
                </div>
                <div class="form-group">
                    <label>Initial Password (optional, defaults to <code>password123</code>)</label>
                    <input type="text" name="password" class="form-control">
                </div>
            @endif

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control">{{ old('notes', $member->notes) }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('members.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
