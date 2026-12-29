@extends('layouts.app')
@section('title', 'My Payments')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header"><h3>Membership Fees</h3></div>
        <div class="card-body">
            <table class="table">
                <thead><tr><th>Date</th><th>Amount</th><th>Year</th></tr></thead>
                <tbody>
                @forelse($membershipFees as $fee)
                    <tr><td>{{ $fee->payment_date->format('d M Y') }}</td><td>@money($fee->amount)</td><td>{{ $fee->year }}</td></tr>
                @empty
                    <tr><td colspan="3">No membership fee payments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3>Grazing Fees</h3></div>
        <div class="card-body">
            <table class="table">
                <thead><tr><th>Date</th><th>Amount</th><th>Year</th></tr></thead>
                <tbody>
                @forelse($grazingFees as $fee)
                    <tr><td>{{ $fee->payment_date->format('d M Y') }}</td><td>@money($fee->amount)</td><td>{{ $fee->year }}</td></tr>
                @empty
                    <tr><td colspan="3">No grazing fee payments yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>My Sales</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Invoice</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td>{{ $sale->invoice_number }}</td>
                    <td>{{ $sale->sale_date->format('d M Y') }}</td>
                    <td>@money($sale->total_amount)</td>
                    <td>@money($sale->amount_paid)</td>
                    <td>@money($sale->balance)</td>
                    <td><span class="badge badge-{{ $sale->payment_status }}">{{ ucfirst($sale->payment_status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6">No sales yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
