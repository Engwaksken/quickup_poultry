@extends('layouts.app')
@section('title', $investment->exists ? 'Edit Investment' : 'Record Investment')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $investment->exists ? 'Edit Investment' : 'Record Investment' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $investment->exists ? route('investments.update', $investment) : route('investments.store') }}">
            @csrf
            @if($investment->exists) @method('PUT') @endif

            <div class="grid-2">
                <div class="form-group">
                    <label>Investor Name *</label>
                    <input type="text" name="investor_name" class="form-control" value="{{ old('investor_name', $investment->investor_name) }}" required>
                </div>
                <div class="form-group">
                    <label>Investor Contact</label>
                    <input type="text" name="investor_contact" class="form-control" value="{{ old('investor_contact', $investment->investor_contact) }}">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Bird</label>
                    <select name="bird_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($birds as $bird)
                            <option value="{{ $bird->id }}" @selected(old('bird_id', $investment->bird_id) == $bird->id)>{{ $bird->tag_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $investment->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $investment->amount) }}" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        @foreach(['active','returned','withdrawn'] as $st)
                            <option value="{{ $st }}" @selected(old('status', $investment->status) == $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Investment Date *</label>
                    <input type="date" name="investment_date" class="form-control" value="{{ old('investment_date', optional($investment->investment_date)->format('Y-m-d')) }}" required>
                </div>
                <div class="form-group">
                    <label>Return Date</label>
                    <input type="date" name="return_date" class="form-control" value="{{ old('return_date', optional($investment->return_date)->format('Y-m-d')) }}">
                </div>
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control">{{ old('notes', $investment->notes) }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('investments.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
