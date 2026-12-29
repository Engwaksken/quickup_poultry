@extends('layouts.app')
@section('title', 'Invoice '.$sale->invoice_number)

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Invoice {{ $sale->invoice_number }}</h3>
        <div class="toolbar-actions">
            <a href="{{ route('sales.invoice', $sale) }}" class="btn btn-secondary" target="_blank"><i class="fa-solid fa-file-pdf"></i> Invoice PDF</a>
            <x-action-menu label="Invoice actions">
                <x-menu-link href="{{ route('sales.receipts', $sale) }}" target="_blank" icon="receipt">Receipts PDF</x-menu-link>
                @if($sale->member && $sale->member->email)
                    <x-menu-post action="{{ route('sales.invoice.email', $sale) }}" icon="envelope">Email invoice</x-menu-post>
                @endif
                <x-menu-delete action="{{ route('sales.destroy', $sale) }}" :confirm="'Delete invoice '.$sale->invoice_number.' and its payments? Stock, birds and ledger entries will be put back.'" />
            </x-action-menu>
        </div>
    </div>
    <div class="card-body">
        <div class="grid-3">
            <p><strong>Member:</strong> {{ $sale->member->name ?? 'Walk-in' }}</p>
            <p><strong>Branch:</strong> {{ $sale->branch->name ?? '—' }}</p>
            <p><strong>Date:</strong> {{ $sale->sale_date->format('d M Y') }}</p>
            <p><strong>Approved By:</strong> {{ $sale->approvedBy->name ?? '—' }}</p>
            <p><strong>Status:</strong> <span class="badge badge-{{ $sale->payment_status }}">{{ ucfirst($sale->payment_status) }}</span></p>
        </div>

        <h4>Items</h4>
        <table class="table">
            <thead><tr><th>Item</th><th>Details</th><th class="num">Qty</th><th class="num">Unit Price</th><th class="num">Total</th></tr></thead>
            <tbody>
            @foreach($sale->items as $item)
                <tr>
                    <td>{{ $item->itemName() }}</td>
                    <td>{{ $item->itemDetail() }}</td>
                    <td class="num">@qty($item->quantity)</td>
                    <td class="num">@money($item->unit_price)</td>
                    <td class="num">@money($item->line_total)</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <table class="total-table">
            <tr><td>Total Amount</td><td>@money($sale->total_amount)</td></tr>
            <tr><td>Amount Paid</td><td>@money($sale->amount_paid)</td></tr>
            <tr class="grand"><td>Balance</td><td>@money($sale->balance)</td></tr>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Payments</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Receipt No.</th><th>Date</th><th class="num">Amount</th><th>Method</th><th>Reference</th><th class="actions">Actions</th></tr></thead>
            <tbody>
            @forelse($sale->payments as $payment)
                <tr>
                    <td>{{ $payment->receipt_number }}</td>
                    <td>{{ $payment->payment_date->format('d M Y') }}</td>
                    <td class="num">@money($payment->amount)</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                    <td>{{ $payment->reference ?? '—' }}</td>
                    <td class="actions">
                        <x-action-menu label="Payment actions">
                            <x-menu-link href="{{ route('sales.receipts', $sale) }}" target="_blank" icon="receipt">Receipts PDF</x-menu-link>
                            @if($sale->member && $sale->member->email)
                                <x-menu-post action="{{ route('sales.payments.email', [$sale, $payment]) }}" icon="envelope">Email receipt</x-menu-post>
                            @endif
                        </x-action-menu>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">No payments recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>

        @if($sale->balance > 0)
        <h4>Record Payment</h4>
        <form method="POST" action="{{ route('sales.payments.store', $sale) }}" class="filter-bar">
            @csrf
            <input type="number" step="0.01" name="amount" placeholder="Amount" class="form-control" max="{{ $sale->balance }}" required>
            <input type="date" name="payment_date" class="form-control" value="{{ now()->toDateString() }}" required>
            <select name="payment_method" class="form-control">
                <option value="cash">Cash</option>
                <option value="mobile_money">Mobile Money</option>
                <option value="bank">Bank Transfer</option>
            </select>
            <input type="text" name="reference" placeholder="Reference (optional)" class="form-control">
            <button type="submit" class="btn btn-primary">Add Payment</button>
        </form>
        @endif
    </div>
</div>
@endsection
