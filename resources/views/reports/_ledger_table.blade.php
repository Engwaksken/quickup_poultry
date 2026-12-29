<table class="table">
    <thead><tr><th>Date</th><th>Reference</th><th>Source</th><th>Account</th><th>Debit</th><th>Credit</th><th>Description</th></tr></thead>
    <tbody>
    @forelse($entries as $entry)
        <tr>
            <td>{{ $entry->transaction_date->format('d M Y') }}</td>
            <td>{{ $entry->reference_no }}</td>
            <td>{{ ucfirst($entry->source_type) }}</td>
            <td>{{ $entry->account->account_name ?? '—' }}</td>
            <td>@money($entry->debit)</td>
            <td>@money($entry->credit)</td>
            <td>{{ $entry->description }}</td>
        </tr>
    @empty
        <tr><td colspan="7">No ledger entries found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $entries->links() }}
