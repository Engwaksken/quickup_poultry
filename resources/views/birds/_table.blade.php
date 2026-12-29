<table class="table">
    <thead><tr><th>Photo</th><th>Tag</th><th>Type</th><th>Weight</th><th>Member</th><th>Branch</th><th>Status</th><th>Source</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($birds as $bird)
        <tr>
            <td>
                @if($bird->photo)
                    <img src="{{ asset($bird->photo) }}" alt="" loading="lazy" style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                @else
                    <i class="fa-solid fa-dove" style="font-size:24px;color:#ccc;"></i>
                @endif
            </td>
            <td>{{ $bird->tag_number }}</td>
            <td>{{ ucfirst($bird->type) }}</td>
            <td>{{ $bird->weight }} kg</td>
            <td>{{ $bird->member->name ?? '—' }}</td>
            <td>{{ $bird->branch->name ?? '—' }}</td>
            <td><span class="badge badge-{{ $bird->status }}">{{ ucfirst($bird->status) }}</span></td>
            <td>{{ ucfirst($bird->source) }}</td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="'Bird '.$bird->tag_number" :extra="['Acquired' => $bird->acquisition_date?->format('d M Y'), 'Cost' => $bird->acquisition_cost > 0 ? 'UGX '.number_format($bird->acquisition_cost) : null, 'Description' => $bird->description, 'Notes' => $bird->notes]" />
                    <x-menu-link href="{{ route('birds.images', $bird) }}" icon="camera">Growth photos</x-menu-link>
                    <x-menu-link href="{{ route('birds.edit', $bird) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('birds.destroy', $bird) }}" confirm="Delete this bird?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty-row">No birds found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $birds->links() }}
