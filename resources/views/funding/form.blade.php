@extends('layouts.app')
@section('title', $funding->exists ? 'Edit Income Source' : 'Record Money In')

@section('content')
<div class="card form-card">
    <div class="card-header"><h3>{{ $funding->exists ? 'Edit '.$funding->source_name : 'Record Money In' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $funding->exists ? route('funding.update', $funding) : route('funding.store') }}">
            @csrf
            @if($funding->exists) @method('PUT') @endif
            <div class="grid-2">
                <x-select name="type" label="Type" :options="\App\Models\FundingSource::TYPES" :value="$funding->type" required hint="Loans and owner capital are not counted as profit." />
                <x-field name="source_name" label="From" :value="$funding->source_name" required maxlength="150" placeholder="Bank, SACCO, person or organisation" />
            </div>
            <div class="grid-2">
                <x-field name="amount" label="Amount received (UGX)" type="number" step="0.01" min="1" :value="$funding->amount" required />
                <x-field name="received_date" label="Date received" type="date" :value="$funding->received_date?->toDateString()" required />
            </div>
            <x-field name="purpose" label="What is it for?" :value="$funding->purpose" maxlength="255" placeholder="e.g. Build a second poultry house" />
            <div class="grid-2" data-loan-only>
                <x-field name="interest_rate" label="Interest rate (%)" type="number" step="0.01" min="0" :value="$funding->interest_rate" hint="For your reference. Record the interest you actually pay with each repayment." />
                <x-field name="due_date" label="Repay by" type="date" :value="$funding->due_date?->toDateString()" />
            </div>
            <div class="grid-2">
                <x-field name="reference" label="Reference number" :value="$funding->reference" maxlength="100" />
                <x-select name="branch_id" label="Branch" :options="$branches" :value="$funding->branch_id" placeholder="— None —" />
            </div>
            <x-field name="notes" label="Notes" type="textarea" :value="$funding->notes" />
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ $funding->exists ? route('funding.show', $funding) : route('funding.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const loanFields = document.querySelector('[data-loan-only]');
    const type = loanFields.closest('form').elements.type;
    const sync = () => { loanFields.hidden = type.value !== 'loan'; };
    type.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
