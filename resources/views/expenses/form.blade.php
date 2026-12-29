@extends('layouts.app')
@section('title', $expense->exists ? 'Edit Expense' : 'Record Expense')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $expense->exists ? 'Edit Expense' : 'Record Expense' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">
            @csrf
            @if($expense->exists) @method('PUT') @endif

            <div class="grid-2">
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" class="form-control" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('category', $expense->category) == $cat)>{{ ucfirst(str_replace('_',' ', $cat)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $expense->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $expense->amount) }}" required>
                </div>
                <div class="form-group">
                    <label>Expense Date *</label>
                    <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', optional($expense->expense_date)->format('Y-m-d')) }}" required>
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control">{{ old('description', $expense->description) }}</textarea>
            </div>

            @if(!$expense->exists)
                <p class="muted">Saving will automatically post a double-entry ledger transaction (debit expense account / credit cash).</p>
            @endif

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('expenses.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
