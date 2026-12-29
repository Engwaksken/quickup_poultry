@extends('layouts.app')
@section('title', $crop->exists ? 'Edit Planting' : 'Record Planting')

@section('content')
<div class="card form-card">
    <div class="card-header"><h3>{{ $crop->exists ? 'Edit '.$crop->crop_name : 'Record Planting' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $crop->exists ? route('crops.update', $crop) : route('crops.store') }}">
            @csrf
            @if($crop->exists) @method('PUT') @endif
            <div class="grid-2">
                <x-field name="crop_name" label="Crop" :value="$crop->crop_name" required maxlength="100" :options="\App\Models\CropPlanting::COMMON_CROPS" placeholder="Pick one or type your own" />
                <x-field name="variety" label="Variety" :value="$crop->variety" maxlength="100" />
            </div>
            <div class="grid-3">
                <x-field name="quantity_planted" label="Quantity planted" type="number" step="0.01" min="0" :value="$crop->quantity_planted" required />
                <x-field name="planting_unit" label="Counted in" :value="$crop->planting_unit" required maxlength="30" :options="\App\Models\CropPlanting::PLANTING_UNITS" />
                <x-field name="area_acres" label="Area (acres)" type="number" step="0.01" min="0" :value="$crop->area_acres" />
            </div>
            <div class="grid-2">
                <x-field name="planted_date" label="Date planted" type="date" :value="$crop->planted_date?->toDateString()" required />
                <x-field name="expected_harvest_date" label="Expected harvest" type="date" :value="$crop->expected_harvest_date?->toDateString()" hint="Shown on the dashboard two weeks before." />
            </div>
            <div class="grid-2">
                <x-field name="field_location" label="Field / garden" :value="$crop->field_location" maxlength="150" placeholder="e.g. Lower garden" />
                <x-select name="branch_id" label="Branch" :options="$branches" :value="$crop->branch_id" placeholder="— None —" />
            </div>
            <div class="grid-2">
                <x-select name="product_id" label="Sold as product" :options="$products" :value="$crop->product_id" placeholder="— Not linked —" hint="Harvests are added to this product's stock automatically." />
                <x-select name="status" label="Status" :options="\App\Models\CropPlanting::STATUSES" :value="$crop->status" required />
            </div>
            <x-field name="planting_cost" label="Planting cost (UGX)" type="number" step="0.01" min="0" :value="$crop->planting_cost" hint="For your reference only. Also record it under Expenses so it counts in the financial reports." />
            <x-field name="notes" label="Notes" type="textarea" :value="$crop->notes" />
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ $crop->exists ? route('crops.show', $crop) : route('crops.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
