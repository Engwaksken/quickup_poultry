<table class="table">
    <thead><tr><th>Date</th><th>Donor</th><th>Contact</th><th>Bird</th><th>Member</th><th>Branch</th><th class="num">Amount</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($donations as $donation)
        <tr>
            <td>{{ $donation->donation_date->format('d M Y') }}</td>
            <td>{{ $donation->donor_name }}</td>
            <td>{{ $donation->donor_contact ?? '—' }}</td>
            <td>{{ $donation->bird->tag_number ?? '—' }}</td>
            <td>{{ $donation->member->name ?? '—' }}</td>
            <td>{{ $donation->branch->name ?? '—' }}</td>
            <td class="num">@money($donation->amount)</td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="'Donation from '.$donation->donor_name" :extra="['Notes' => $donation->notes]" />
                    <x-menu-link href="{{ route('donations.edit', $donation) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('donations.destroy', $donation) }}" confirm="Delete this donation?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">No donations found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $donations->links() }}
