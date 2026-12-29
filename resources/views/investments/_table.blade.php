<table class="table">
    <thead><tr><th>Date</th><th>Investor</th><th>Contact</th><th>Bird</th><th>Branch</th><th class="num">Amount</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($investments as $investment)
        <tr>
            <td>{{ $investment->investment_date->format('d M Y') }}</td>
            <td>{{ $investment->investor_name }}</td>
            <td>{{ $investment->investor_contact ?? '—' }}</td>
            <td>{{ $investment->bird->tag_number ?? '—' }}</td>
            <td>{{ $investment->branch->name ?? '—' }}</td>
            <td class="num">@money($investment->amount)</td>
            <td><span class="badge badge-{{ $investment->status }}">{{ ucfirst($investment->status) }}</span></td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="'Investment by '.$investment->investor_name" :extra="['Return date' => $investment->return_date?->format('d M Y'), 'Notes' => $investment->notes]" />
                    <x-menu-link href="{{ route('investments.edit', $investment) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('investments.destroy', $investment) }}" confirm="Delete this investment?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">No investments found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $investments->links() }}
