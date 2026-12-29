@extends('layouts.app')
@section('title', $asset->exists ? 'Edit Asset' : 'Add Asset')

@section('content')
<div class="card form-card">
    <div class="card-header"><h3>{{ $asset->exists ? 'Edit '.$asset->name : 'Add Asset' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}">
            @csrf
            @if($asset->exists) @method('PUT') @endif
            <div class="grid-2">
                <x-field name="name" label="Asset" :value="$asset->name" required maxlength="150" placeholder="e.g. Egg incubator" />
                <x-select name="category" label="Category" :options="\App\Models\FarmAsset::CATEGORIES" :value="$asset->category" placeholder="Choose a category" required />
            </div>
            <div class="grid-3">
                <x-field name="acquisition_date" label="Date acquired" type="date" :value="$asset->acquisition_date?->toDateString()" required />
                <x-field name="quantity" label="Quantity" type="number" step="0.01" min="0.01" :value="$asset->quantity" required />
                <x-select name="status" label="Status" :options="\App\Models\FarmAsset::STATUSES" :value="$asset->status" required />
            </div>
            <div class="grid-2">
                <x-field name="acquisition_cost" label="Total cost (UGX)" type="number" step="0.01" min="0" :value="$asset->acquisition_cost" required hint="0 if it was given to the farm." />
                <x-field name="current_value" label="Value now (UGX)" type="number" step="0.01" min="0" :value="$asset->current_value" hint="Leave blank to use the cost." />
            </div>
            <div class="grid-2">
                <x-select name="funding_source_id" label="Paid from" :options="$fundingSources" :value="$asset->funding_source_id" placeholder="Farm money" hint="Pick the loan or grant that paid for it, if any." />
                <x-select name="branch_id" label="Branch" :options="$branches" :value="$asset->branch_id" placeholder="— None —" />
            </div>
            <div class="grid-2">
                <x-field name="supplier" label="Bought from" :value="$asset->supplier" maxlength="150" />
                <x-field name="location" label="Where it is kept" :value="$asset->location" maxlength="150" />
            </div>
            <x-field name="notes" label="Notes" type="textarea" :value="$asset->notes" />
            <label class="check">
                {{-- After a failed save, an unticked box is simply missing from the old input. --}}
                <input type="checkbox" name="post_to_ledger" value="1" @checked(session()->hasOldInput() ? old('post_to_ledger') : $asset->post_to_ledger)>
                <span>Take the cost out of Cash in the ledger. Untick for assets you already owned before using this system.</span>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('assets.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
