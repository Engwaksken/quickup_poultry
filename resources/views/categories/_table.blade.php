<table class="table">
    <thead><tr><th>Category</th><th>Description</th><th class="num">Products</th><th>Status</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($categories as $category)
        <tr>
            <td><a href="{{ route('products.index', ['category_id' => $category->id]) }}">{{ $category->name }}</a></td>
            <td>{{ $category->description ?? '—' }}</td>
            <td class="num">{{ $category->products_count }}</td>
            <td><span class="badge badge-{{ $category->status }}">{{ ucfirst($category->status) }}</span></td>
            <td class="actions">
                <x-action-menu :label="'Actions for '.$category->name">
                    <x-menu-link href="{{ route('products.index', ['category_id' => $category->id]) }}" icon="basket-shopping">View products</x-menu-link>
                    <x-menu-link href="{{ route('products.create', ['category_id' => $category->id]) }}" icon="plus">Add product</x-menu-link>
                    <x-menu-link href="{{ route('categories.edit', $category) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('categories.destroy', $category) }}" :confirm="'Delete the category '.$category->name.'?'" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="empty-row">No categories found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $categories->links() }}
