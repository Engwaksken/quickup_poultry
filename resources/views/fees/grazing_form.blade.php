@extends('layouts.app')
@section('title', 'Record Grazing Fee')

@section('content')
<div class="card">
    <div class="card-header"><h3>Record Grazing Fee</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('fees.grazing.store') }}">
            @csrf
            <div class="grid-2">
                <div class="form-group">
                    <label>Member</label>
                    <select name="member_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Bird</label>
                    <select name="bird_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($birds as $bird)
                            <option value="{{ $bird->id }}">{{ $bird->tag_number }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="20000" required>
                </div>
                <div class="form-group">
                    <label>Payment Date *</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required>
                </div>
            </div>
            <div class="form-group">
                <label>Year</label>
                <input type="number" name="year" class="form-control" value="{{ now()->year }}">
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('fees.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
