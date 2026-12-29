<table class="table">
    <thead><tr><th>Received</th><th>From</th><th>Type</th><th>Purpose</th><th class="num">Amount</th><th class="num">Still owed</th><th>Due</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($sources as $source)
        <tr>
            <td>{{ $source->received_date->format('d M Y') }}</td>
            <td><a href="{{ route('funding.show', $source) }}">{{ $source->source_name }}</a></td>
            <td>{{ \App\Models\FundingSource::TYPES[$source->type] ?? $source->type }}</td>
            <td>{{ $source->purpose ?? '—' }}</td>
            <td class="num">@money($source->amount)</td>
            <td class="num">@if($source->isLoan())@money($source->outstanding())@else — @endif</td>
            <td>{{ $source->due_date?->format('d M Y') ?? '—' }}</td>
            <td><span class="badge badge-{{ $source->state() }}">{{ ucfirst($source->state()) }}</span></td>
            <td class="actions">
                <x-action-menu :label="'Actions for '.$source->source_name">
                    <x-menu-link href="{{ route('funding.show', $source) }}" icon="eye">View</x-menu-link>
                    @if($source->isLoan() && $source->outstanding() > 0)
                        <x-menu-link href="{{ route('funding.show', $source) }}#repay" icon="money-bill-transfer">Record repayment</x-menu-link>
                    @endif
                    <x-menu-link href="{{ route('assets.create', ['funding' => $source->id]) }}" icon="tractor">Add asset bought with this</x-menu-link>
                    <x-menu-link href="{{ route('funding.edit', $source) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('funding.destroy', $source) }}" :confirm="'Delete this record from '.$source->source_name.'? Its ledger entries will be removed too.'" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty-row">Nothing recorded yet.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $sources->links() }}
