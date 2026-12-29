<table class="table">
    <thead><tr><th>Date</th><th>Member</th><th class="num">Amount</th><th>Year</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($membershipFees as $fee)
        <tr>
            <td>{{ $fee->payment_date->format('d M Y') }}</td>
            <td>{{ $fee->member->name ?? '—' }}</td>
            <td class="num">@money($fee->amount)</td>
            <td>{{ $fee->year ?? '—' }}</td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="'Membership fee'" :extra="['Notes' => $fee->notes]" />
                    <x-menu-delete action="{{ route('fees.membership.destroy', $fee) }}" confirm="Delete this fee record?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty-row">No membership fees found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $membershipFees->links() }}
