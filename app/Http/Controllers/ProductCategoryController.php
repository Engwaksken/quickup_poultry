<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductCategoryController extends Controller
{
    use RespondsWithList;

    public function index(Request $request)
    {
        $categories = ProductCategory::withCount('products')
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->q.'%'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return $this->renderList($request, 'categories.index', 'categories._table', compact('categories'));
    }

    public function create()
    {
        return view('categories.form', ['category' => new ProductCategory(['status' => 'active', 'income_account_code' => '4020'])]);
    }

    public function store(Request $request)
    {
        ProductCategory::create($this->validated($request));

        return redirect()->route('categories.index')->with('success', 'Category added.');
    }

    public function edit(ProductCategory $category)
    {
        return view('categories.form', compact('category'));
    }

    public function update(Request $request, ProductCategory $category)
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    public function destroy(ProductCategory $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', "\"{$category->name}\" still has products. Move or delete them first, or make the category inactive.");
        }

        $category->delete();

        return redirect()->route('categories.index')->with('success', 'Category deleted.');
    }

    protected function validated(Request $request, ?ProductCategory $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('product_categories')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'income_account_code' => ['required', Rule::in(array_keys(ProductCategory::INCOME_ACCOUNTS))],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }
}
