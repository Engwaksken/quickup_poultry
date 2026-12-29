<table class="table">
    <thead><tr><th>No.</th><th>Name</th><th>Phone</th><th>Branch</th><th>Birds</th><th>Fee Paid</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($members as $member)
        <tr>
            <td>{{ $member->membership_number }}</td>
            <td>{{ $member->name }}</td>
            <td>{{ $member->phone ?? '—' }}</td>
            <td>{{ $member->branch->name ?? '—' }}</td>
            <td>{{ $member->birds_count }}</td>
            <td>{{ $member->membership_fee_paid ? 'Yes' : 'No' }}</td>
            <td><span class="badge badge-{{ $member->status }}">{{ ucfirst($member->status) }}</span></td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-link href="{{ route('members.edit', $member) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('members.destroy', $member) }}" confirm="Remove this member?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">No members found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $members->links() }}
