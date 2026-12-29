<table class="table">
    <thead><tr><th>Date</th><th>Member</th><th>Bird</th><th class="num">Amount</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($grazingFees as $fee)
        <tr>
            <td>{{ $fee->payment_date->format('d M Y') }}</td>
            <td>{{ $fee->member->name ?? '—' }}</td>
            <td>{{ $fee->bird->tag_number ?? '—' }}</td>
            <td class="num">@money($fee->amount)</td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="'Grazing fee'" :extra="['Year' => $fee->year, 'Notes' => $fee->notes]" />
                    <x-menu-delete action="{{ route('fees.grazing.destroy', $fee) }}" confirm="Delete this fee record?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty-row">No grazing fees found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $grazingFees->links() }}
