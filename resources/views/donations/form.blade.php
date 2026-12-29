@extends('layouts.app')
@section('title', $donation->exists ? 'Edit Donation' : 'Record Donation')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $donation->exists ? 'Edit Donation' : 'Record Donation' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $donation->exists ? route('donations.update', $donation) : route('donations.store') }}">
            @csrf
            @if($donation->exists) @method('PUT') @endif

            <div class="grid-2">
                <div class="form-group">
                    <label>Donor Name *</label>
                    <input type="text" name="donor_name" class="form-control" value="{{ old('donor_name', $donation->donor_name) }}" required>
                </div>
                <div class="form-group">
                    <label>Donor Contact</label>
                    <input type="text" name="donor_contact" class="form-control" value="{{ old('donor_contact', $donation->donor_contact) }}">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Bird</label>
                    <select name="bird_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($birds as $bird)
                            <option value="{{ $bird->id }}" @selected(old('bird_id', $donation->bird_id) == $bird->id)>{{ $bird->tag_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Member</label>
                    <select name="member_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}" @selected(old('member_id', $donation->member_id) == $member->id)>{{ $member->name }}</option>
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
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $donation->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $donation->amount) }}">
                </div>
            </div>

            <div class="form-group">
                <label>Donation Date *</label>
                <input type="date" name="donation_date" class="form-control" value="{{ old('donation_date', optional($donation->donation_date)->format('Y-m-d')) }}" required>
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control">{{ old('notes', $donation->notes) }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('donations.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
