<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SaleItem;
use App\Services\ExportService;
use App\Services\StockService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    use RespondsWithList;

    public function __construct(protected ExportService $exporter, protected StockService $stock) {}

    public function index(Request $request)
    {
        $products = $this->filtered($request)->paginate(20)->withQueryString();

        return $this->renderList($request, 'products.index', 'products._table', [
            'products' => $products,
            'categories' => ProductCategory::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form(new Product(['unit' => 'piece', 'status' => 'active', 'category_id' => $request->integer('category_id') ?: null]));
    }

    public function store(Request $request)
    {
        $product = Product::create($this->validated($request));

        return redirect()->route('products.show', $product)->with('success', 'Product added. Record its opening stock below.');
    }

    /** Sales, stock and history for one product. */
    public function show(Product $product)
    {
        $product->load('category');

        $sold = fn () => SaleItem::where('product_id', $product->id)
            ->whereHas('sale', fn ($sale) => $sale->where('status', 'approved'));

        $thisMonth = $sold()->whereHas('sale', fn ($sale) => $sale->whereBetween('sale_date', [
            now()->startOfMonth()->toDateString(), now()->toDateString(),
        ]));

        return view('products.show', [
            'product' => $product,
            'stats' => [
                'sold' => $sold()->sum('quantity'),
                'revenue' => $sold()->sum('line_total'),
                'month_sold' => (clone $thisMonth)->sum('quantity'),
                'month_revenue' => (clone $thisMonth)->sum('line_total'),
            ],
            'saleItems' => $sold()->with('sale.member')->latest('id')->paginate(10, ['*'], 'sales_page')->withQueryString(),
            'movements' => $product->stockMovements()->with('recordedBy')->latest('movement_date')->latest('id')
                ->paginate(10, ['*'], 'stock_page')->withQueryString(),
        ]);
    }

    public function edit(Product $product)
    {
        return $this->form($product);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        if ($product->saleItems()->exists()) {
            return back()->with('error', "\"{$product->name}\" has sales, so it can't be deleted. Edit it and set it to inactive to hide it from new sales.");
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    public function storeStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'type' => ['required', 'in:production,purchase,loss,count'],
            'quantity' => ['required', 'numeric', $request->input('type') === 'count' ? 'min:0' : 'min:0.01', 'max:99999999'],
            'movement_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $quantity = (float) $data['quantity'];

        if ($data['type'] === 'count') {
            $this->stock->count($product->id, $quantity, $data['movement_date'], $data['notes'] ?? null, $request->user()->id);
        } else {
            $this->stock->move(
                $product->id, $data['type'], $data['type'] === 'loss' ? -$quantity : $quantity,
                $data['movement_date'], notes: $data['notes'] ?? null, recordedBy: $request->user()->id,
            );
        }

        return redirect()->route('products.show', $product)->with('success', 'Stock updated.');
    }

    public function export(Request $request, string $format)
    {
        $rows = $this->filtered($request)->get()->map(fn (Product $p) => [
            $p->name, $p->category->name ?? '', $p->unit, (float) $p->unit_price, Format::quantity($p->stock_quantity),
            Format::quantity($p->sold_quantity), (float) $p->sold_revenue, ucfirst($p->status),
        ]);

        return $this->exporter->list($format, 'Products',
            ['Product', 'Category', 'Unit', 'Price (UGX)', 'In stock', 'Sold', 'Sales (UGX)', 'Status'], $rows, 'products', 'landscape');
    }

    protected function filtered(Request $request): Builder
    {
        $approved = fn ($item) => $item->whereHas('sale', fn ($sale) => $sale->where('status', 'approved'));

        return Product::with('category')
            ->withSum(['saleItems as sold_quantity' => $approved], 'quantity')
            ->withSum(['saleItems as sold_revenue' => $approved], 'line_total')
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->category_id))
            ->when($request->input('stock') === 'low', fn ($query) => $query->lowStock())
            ->orderBy('name');
    }

    protected function form(Product $product)
    {
        return view('products.form', [
            'product' => $product,
            'categories' => ProductCategory::where('status', 'active')
                ->when($product->category_id, fn ($query) => $query->orWhere('id', $product->category_id))
                ->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    protected function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:product_categories,id'],
            'name' => ['required', 'string', 'max:120', Rule::unique('products')
                ->where('category_id', $request->input('category_id'))->ignore($product?->id)],
            'unit' => ['required', 'string', 'max:30'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'low_stock_level' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $data['low_stock_level'] ??= 0;

        return $data;
    }
}
