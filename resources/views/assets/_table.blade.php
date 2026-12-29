<table class="table">
    <thead><tr><th>Asset</th><th>Category</th><th class="num">Qty</th><th>Acquired</th><th class="num">Cost</th><th class="num">Value now</th><th>Paid from</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($assets as $asset)
        <tr>
            <td>{{ $asset->name }}@if($asset->location)<br><span class="muted">{{ $asset->location }}</span>@endif</td>
            <td>{{ \App\Models\FarmAsset::CATEGORIES[$asset->category] ?? $asset->category }}</td>
            <td class="num">@qty($asset->quantity)</td>
            <td>{{ $asset->acquisition_date->format('d M Y') }}</td>
            <td class="num">@money($asset->acquisition_cost)</td>
            <td class="num">@money($asset->current_value ?? $asset->acquisition_cost)</td>
            <td>
                @if($asset->fundingSource && auth()->user()->canAccessMenu('funding'))
                    <a href="{{ route('funding.show', $asset->fundingSource) }}">{{ $asset->fundingSource->source_name }}</a>
                @else
                    {{ $asset->fundingSource->source_name ?? 'Farm money' }}
                @endif
            </td>
            <td><span class="badge badge-{{ $asset->status }}">{{ \App\Models\FarmAsset::STATUSES[$asset->status] ?? $asset->status }}</span></td>
            <td class="actions">
                <x-action-menu :label="'Actions for '.$asset->name">
                    <x-menu-view :title="$asset->name" :extra="['Bought from' => $asset->supplier, 'Branch' => $asset->branch?->name, 'Notes' => $asset->notes]" />
                    <x-menu-link href="{{ route('assets.edit', $asset) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('assets.destroy', $asset) }}" :confirm="'Delete '.$asset->name.'? If it was sold or thrown away, edit its status instead.'" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty-row">No assets found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $assets->links() }}
