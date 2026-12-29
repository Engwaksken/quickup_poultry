@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')

@php $u = auth()->user(); @endphp
<div class="quick-actions">
    @if($u->canAccessMenu('sales'))<a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="fa-solid fa-cart-plus"></i> New sale</a>@endif
    @if($u->canAccessMenu('expenses'))<a href="{{ route('expenses.create') }}" class="btn btn-secondary"><i class="fa-solid fa-money-bill-wave"></i> Record expense</a>@endif
    @if($u->canAccessMenu('products'))<a href="{{ route('products.index') }}" class="btn btn-secondary"><i class="fa-solid fa-boxes-stacked"></i> Update stock</a>@endif
    @if($u->canAccessMenu('crops'))<a href="{{ route('crops.create') }}" class="btn btn-secondary"><i class="fa-solid fa-seedling"></i> Record planting</a>@endif
    @if($u->canAccessMenu('funding'))<a href="{{ route('funding.create') }}" class="btn btn-secondary"><i class="fa-solid fa-hand-holding-dollar"></i> Record loan or income</a>@endif
</div>

<div class="stats-grid">
    <x-stat icon="cart-shopping" label="Total sales">@money($stats['total_sales'])</x-stat>
    <x-stat icon="money-bill-wave" label="Total expenses">@money($stats['total_expenses'])</x-stat>
    <x-stat icon="scale-balanced" label="Net income">@money($stats['net_income'])</x-stat>
    <x-stat icon="hourglass-half" label="Loans still owed">@money($stats['loans_owed'])</x-stat>
    <x-stat icon="tractor" label="Value of farm assets">@money($stats['asset_value'])</x-stat>
    <x-stat icon="chart-line" label="Investments">@money($stats['total_investments'])</x-stat>
    <x-stat icon="dove" label="Active birds">{{ $stats['total_birds'] }}</x-stat>
    <x-stat icon="seedling" label="Crops in the ground">{{ $stats['crops_growing'] }}</x-stat>
    <x-stat icon="users" label="Active members">{{ $stats['total_members'] }}</x-stat>
    <x-stat icon="building" label="Branches">{{ $stats['total_branches'] }}</x-stat>
    <x-stat icon="gift" label="Donations">{{ $stats['total_donations'] }}</x-stat>
</div>

@if($u->canAccessMenu('products') && $lowStock->isNotEmpty())
    <div class="alert alert-warning">
        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <div><strong>Low stock:</strong>
            @foreach($lowStock as $product)<a href="{{ route('products.show', $product) }}#stock">{{ $product->name }}</a> (@qty($product->stock_quantity) {{ $product->unit }}){{ $loop->last ? '' : ', ' }}@endforeach
        </div>
    </div>
@endif
@if($u->canAccessMenu('crops') && $harvestSoon->isNotEmpty())
    <div class="alert alert-info">
        <i class="fa-solid fa-seedling" aria-hidden="true"></i>
        <div><strong>Harvest due:</strong>
            @foreach($harvestSoon as $crop)<a href="{{ route('crops.show', $crop) }}">{{ $crop->crop_name }}</a> ({{ $crop->expected_harvest_date->format('d M') }}){{ $loop->last ? '' : ', ' }}@endforeach
        </div>
    </div>
@endif

<div class="tabs">
    <button type="button" class="tab-btn active" data-tab="bird-status">Bird Status Breakdown</button>
    <button type="button" class="tab-btn" data-tab="recent-sales">Recent Sales</button>
    <button type="button" class="tab-btn" data-tab="recent-expenses">Recent Expenses</button>
</div>

<div class="tab-content active" id="tab-bird-status">
    <table class="table">
        <thead><tr><th>Status</th><th>Count</th></tr></thead>
        <tbody>
        @forelse($birdStats as $status => $count)
            <tr><td>{{ ucfirst($status) }}</td><td>{{ $count }}</td></tr>
        @empty
            <tr><td colspan="2">No birds recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="tab-content" id="tab-recent-sales">
    <table class="table">
        <thead><tr><th>Invoice</th><th>Member</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @forelse($recentSales as $sale)
            <tr>
                <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                <td>{{ $sale->member->name ?? '—' }}</td>
                <td class="num">@money($sale->total_amount)</td>
            </tr>
        @empty
            <tr><td colspan="3">No sales yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="tab-content" id="tab-recent-expenses">
    <table class="table">
        <thead><tr><th>Category</th><th>Branch</th><th class="num">Amount</th></tr></thead>
        <tbody>
        @forelse($recentExpenses as $expense)
            <tr>
                <td>{{ ucfirst(str_replace('_', ' ', $expense->category)) }}</td>
                <td>{{ $expense->branch->name ?? '—' }}</td>
                <td class="num">@money($expense->amount)</td>
            </tr>
        @empty
            <tr><td colspan="3">No expenses yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@endsection
