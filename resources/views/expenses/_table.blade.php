<table class="table">
    <thead><tr><th>Date</th><th>Category</th><th>Branch</th><th>Description</th><th>Recorded By</th><th class="num">Amount</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($expenses as $expense)
        <tr>
            <td>{{ $expense->expense_date->format('d M Y') }}</td>
            <td>{{ ucfirst(str_replace('_',' ', $expense->category)) }}</td>
            <td>{{ $expense->branch->name ?? '—' }}</td>
            <td>{{ $expense->description ?? '—' }}</td>
            <td>{{ $expense->recordedBy->name ?? '—' }}</td>
            <td class="num">@money($expense->amount)</td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="'Expense'" />
                    <x-menu-link href="{{ route('expenses.edit', $expense) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('expenses.destroy', $expense) }}" confirm="Delete this expense?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty-row">No expenses found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $expenses->links() }}
