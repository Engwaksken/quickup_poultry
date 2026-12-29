<table class="table">
    <thead><tr><th>Product</th><th>Category</th><th class="num">Price</th><th class="num">In stock</th><th class="num">Sold</th><th class="num">Total sales</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($products as $product)
        <tr>
            <td><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></td>
            <td>{{ $product->category->name ?? '—' }}</td>
            <td class="num">@money($product->unit_price) / {{ $product->unit }}</td>
            <td class="num">@qty($product->stock_quantity) {{ $product->unit }} @if($product->isLowStock())<span class="badge badge-pending">Low</span>@endif</td>
            <td class="num">@qty($product->sold_quantity) {{ $product->unit }}</td>
            <td class="num">@money($product->sold_revenue)</td>
            <td><span class="badge badge-{{ $product->status }}">{{ ucfirst($product->status) }}</span></td>
            <td class="actions">
                <x-action-menu :label="'Actions for '.$product->name">
                    <x-menu-link href="{{ route('products.show', $product) }}" icon="chart-simple">Sales and history</x-menu-link>
                    <x-menu-link href="{{ route('products.show', $product) }}#stock" icon="boxes-stacked">Update stock</x-menu-link>
                    @if($product->status === 'active' && auth()->user()->canAccessMenu('sales'))
                        <x-menu-link href="{{ route('sales.create', ['product_id' => $product->id]) }}" icon="cart-plus">Sell</x-menu-link>
                    @endif
                    <x-menu-link href="{{ route('products.edit', $product) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('products.destroy', $product) }}" :confirm="'Delete '.$product->name.' and its stock history?'" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">No products found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $products->links() }}
