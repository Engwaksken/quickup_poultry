<table class="table">
    <thead><tr><th>Invoice</th><th>Date</th><th>Member</th><th>Branch</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($sales as $sale)
        <tr>
            <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
            <td>{{ $sale->sale_date->format('d M Y') }}</td>
            <td>{{ $sale->member->name ?? 'Walk-in' }}</td>
            <td>{{ $sale->branch->name ?? '—' }}</td>
            <td class="num">@money($sale->total_amount)</td>
            <td class="num">@money($sale->amount_paid)</td>
            <td class="num">@money($sale->balance)</td>
            <td><span class="badge badge-{{ $sale->payment_status }}">{{ ucfirst($sale->payment_status) }}</span></td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-link href="{{ route('sales.show', $sale) }}" icon="eye">View</x-menu-link>
                    <x-menu-link href="{{ route('sales.invoice', $sale) }}" target="_blank" icon="file-pdf">Invoice PDF</x-menu-link>
                    <x-menu-link href="{{ route('sales.receipts', $sale) }}" target="_blank" icon="receipt">Receipts PDF</x-menu-link>
                    <x-menu-delete action="{{ route('sales.destroy', $sale) }}" :confirm="'Delete invoice '.$sale->invoice_number.' and its payments? Stock, birds and ledger entries will be put back.'" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty-row">No sales found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $sales->links() }}
