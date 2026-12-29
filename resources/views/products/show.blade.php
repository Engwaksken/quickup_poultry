@extends('layouts.app')
@section('title', $product->name)

@section('content')
<div class="page-header">
    <div>
        <h2>{{ $product->name }}</h2>
        <p class="page-subtitle">{{ $product->category->name ?? '—' }} · @money($product->unit_price) per {{ $product->unit }}</p>
    </div>
    <div class="toolbar-actions">
        @if($product->status === 'active' && auth()->user()->canAccessMenu('sales'))
            <a href="{{ route('sales.create', ['product_id' => $product->id]) }}" class="btn btn-primary"><i class="fa-solid fa-cart-plus"></i> Sell</a>
        @endif
        <x-action-menu :label="'Actions for '.$product->name">
            <x-menu-link href="{{ route('products.edit', $product) }}" icon="pen">Edit</x-menu-link>
            <x-menu-link href="{{ route('products.index') }}" icon="arrow-left" data-modal-close>All products</x-menu-link>
            <x-menu-delete action="{{ route('products.destroy', $product) }}" :confirm="'Delete '.$product->name.' and its stock history?'" />
        </x-action-menu>
    </div>
</div>

<div class="stats-grid">
    <x-stat icon="boxes-stacked" :label="'In stock ('.$product->unit.')'.($product->isLowStock() ? ' · low' : '')">@qty($product->stock_quantity)</x-stat>
    <x-stat icon="calendar-day" :label="'Sold this month ('.$product->unit.')'">@qty($stats['month_sold'])</x-stat>
    <x-stat icon="coins" label="Sales this month">@money($stats['month_revenue'])</x-stat>
    <x-stat icon="cart-shopping" :label="'Sold all time ('.$product->unit.')'">@qty($stats['sold'])</x-stat>
    <x-stat icon="sack-dollar" label="Sales all time">@money($stats['revenue'])</x-stat>
</div>

<div class="card" id="stock">
    <div class="card-header"><h3>Update Stock</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('products.stock.store', $product) }}">
            @csrf
            <div class="form-row">
                <x-select name="type" label="What happened?" required :options="[
                    'production' => 'Collected / produced (add)',
                    'purchase' => 'Bought in (add)',
                    'loss' => 'Lost, broken or eaten (remove)',
                    'count' => 'Counted stock (set to this number)',
                ]" />
                <x-field name="quantity" :label="'Quantity ('.$product->unit.')'" type="number" step="0.01" min="0" required />
                <x-field name="movement_date" label="Date" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />
                <x-field name="notes" label="Notes" maxlength="255" />
            </div>
            <button type="submit" class="btn btn-primary">Save stock</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Sales of {{ $product->name }}</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Date</th><th>Invoice</th><th>Buyer</th><th class="num">Quantity</th><th class="num">Unit price</th><th class="num">Total</th></tr></thead>
            <tbody>
            @forelse($saleItems as $item)
                <tr>
                    <td>{{ $item->sale->sale_date->format('d M Y') }}</td>
                    <td><a href="{{ route('sales.show', $item->sale) }}">{{ $item->sale->invoice_number }}</a></td>
                    <td>{{ $item->sale->member->name ?? 'Walk-in' }}</td>
                    <td class="num">@qty($item->quantity) {{ $product->unit }}</td>
                    <td class="num">@money($item->unit_price)</td>
                    <td class="num">@money($item->line_total)</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">Not sold yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $saleItems->links() }}
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Stock History</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Date</th><th>What happened</th><th class="num">Change</th><th>Notes</th><th>Recorded by</th></tr></thead>
            <tbody>
            @forelse($movements as $movement)
                <tr>
                    <td>{{ $movement->movement_date->format('d M Y') }}</td>
                    <td>{{ \App\Models\StockMovement::TYPES[$movement->type] ?? ucfirst($movement->type) }}</td>
                    <td class="num {{ $movement->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ $movement->quantity > 0 ? '+' : '' }}@qty($movement->quantity)</td>
                    <td>{{ $movement->notes ?? '—' }}</td>
                    <td>{{ $movement->recordedBy->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-row">No stock recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $movements->links() }}
    </div>
</div>
@endsection
