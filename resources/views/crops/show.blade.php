@extends('layouts.app')
@section('title', $crop->crop_name)

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $crop->crop_name }}{{ $crop->variety ? ' · '.$crop->variety : '' }}</h2>
        <p class="page-subtitle">@qty($crop->quantity_planted) {{ $crop->planting_unit }} planted {{ $crop->planted_date->format('d M Y') }}</p>
    </div>
    <x-action-menu :label="'Actions for '.$crop->crop_name">
        <x-menu-link href="{{ route('crops.edit', $crop) }}" icon="pen">Edit</x-menu-link>
        <x-menu-link href="{{ route('crops.index') }}" icon="arrow-left" data-modal-close>All crops</x-menu-link>
        <x-menu-delete action="{{ route('crops.destroy', $crop) }}" :confirm="'Delete this planting of '.$crop->crop_name.'?'" />
    </x-action-menu>
</div>

<div class="card">
    <div class="card-body">
        <dl class="details">
            <div><dt>Status</dt><dd><span class="badge badge-{{ $crop->status }}">{{ \App\Models\CropPlanting::STATUSES[$crop->status] ?? $crop->status }}</span></dd></div>
            <div><dt>Field</dt><dd>{{ $crop->field_location ?? '—' }}</dd></div>
            <div><dt>Area</dt><dd>@if($crop->area_acres)@qty($crop->area_acres) acres @else — @endif</dd></div>
            <div><dt>Expected harvest</dt><dd>{{ $crop->expected_harvest_date?->format('d M Y') ?? '—' }}</dd></div>
            <div><dt>Planting cost</dt><dd>@money($crop->planting_cost)</dd></div>
            <div><dt>Branch</dt><dd>{{ $crop->branch->name ?? '—' }}</dd></div>
            <div><dt>Sold as</dt><dd>@if($crop->product)<a href="{{ route('products.show', $crop->product) }}">{{ $crop->product->name }}</a>@else Not linked @endif</dd></div>
        </dl>
        @if($crop->notes)<p class="notes">{{ $crop->notes }}</p>@endif
    </div>
</div>

<div class="card" id="harvest">
    <div class="card-header"><h3>Record Harvest</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('crops.harvests.store', $crop) }}">
            @csrf
            <div class="form-row">
                <x-field name="quantity" :label="'Quantity'.($crop->product ? ' ('.$crop->product->unit.')' : '')" type="number" step="0.01" min="0.01" required />
                @unless($crop->product)
                    <x-field name="unit" label="Unit" required maxlength="30" :options="\App\Models\Product::UNITS" placeholder="e.g. kg" />
                @endunless
                <x-field name="harvest_date" label="Date" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />
                <x-field name="notes" label="Notes" maxlength="255" />
            </div>
            @if($crop->product)<p class="muted">This will be added to {{ $crop->product->name }} stock.</p>@endif
            <button type="submit" class="btn btn-primary">Save harvest</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Harvests</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Date</th><th class="num">Quantity</th><th>Notes</th><th class="actions">Actions</th></tr></thead>
            <tbody>
            @forelse($crop->harvests as $harvest)
                <tr>
                    <td>{{ $harvest->harvest_date->format('d M Y') }}</td>
                    <td class="num">@qty($harvest->quantity) {{ $harvest->unit }}</td>
                    <td>{{ $harvest->notes ?? '—' }}</td>
                    <td class="actions">
                        <x-action-menu label="Harvest actions">
                            <x-menu-delete action="{{ route('crops.harvests.destroy', [$crop, $harvest]) }}" confirm="Delete this harvest? Any stock it added will be removed." />
                        </x-action-menu>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty-row">Nothing harvested yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
