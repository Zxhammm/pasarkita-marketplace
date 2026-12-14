<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** FR-ADM-04 / RBAC: Moderasi produk (nonaktifkan produk yang melanggar). */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $categoryId = $request->query('category_id');

        $products = Product::with(['store', 'category'])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('store', fn ($s) => $s->where('store_name', 'like', "%{$search}%"))))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.products', compact('products', 'search', 'categories', 'categoryId'));
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', 'Produk "'.$product->name.'" '.($product->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }
}
