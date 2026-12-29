<table class="table">
    <thead><tr><th>Crop</th><th>Field</th><th class="num">Planted</th><th>Date planted</th><th>Expected harvest</th><th>Harvested so far</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($crops as $crop)
        <tr>
            <td><a href="{{ route('crops.show', $crop) }}">{{ $crop->crop_name }}</a>@if($crop->variety)<br><span class="muted">{{ $crop->variety }}</span>@endif</td>
            <td>{{ $crop->field_location ?? '—' }}</td>
            <td class="num">@qty($crop->quantity_planted) {{ $crop->planting_unit }}</td>
            <td>{{ $crop->planted_date->format('d M Y') }}</td>
            <td>{{ $crop->expected_harvest_date?->format('d M Y') ?? '—' }}</td>
            <td>
                @forelse($crop->harvests->groupBy('unit') as $unit => $harvests)
                    @qty($harvests->sum('quantity')) {{ $unit }}@if(!$loop->last), @endif
                @empty
                    —
                @endforelse
            </td>
            <td><span class="badge badge-{{ $crop->status }}">{{ \App\Models\CropPlanting::STATUSES[$crop->status] ?? $crop->status }}</span></td>
            <td class="actions">
                <x-action-menu :label="'Actions for '.$crop->crop_name">
                    <x-menu-link href="{{ route('crops.show', $crop) }}" icon="eye">View</x-menu-link>
                    <x-menu-link href="{{ route('crops.show', $crop) }}#harvest" icon="basket-shopping">Record harvest</x-menu-link>
                    <x-menu-link href="{{ route('crops.edit', $crop) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('crops.destroy', $crop) }}" :confirm="'Delete this planting of '.$crop->crop_name.'?'" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">No crops found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $crops->links() }}
