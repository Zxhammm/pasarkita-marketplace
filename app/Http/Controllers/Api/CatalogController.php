<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = Category::withCount(['products' => fn ($q) => $q->visible()])->orderBy('name')->get();

        return response()->json(['data' => $categories]);
    }

    public function products(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search'));
        $categoryId = $request->query('category_id');
        $limit = min(50, max(1, (int) $request->query('limit', 12)));

        $products = Product::visible()
            ->with(['store:id,store_name,address,latitude,longitude', 'category:id,name,slug'])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('store', fn ($s) => $s->where('store_name', 'like', "%{$search}%"))))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->latest('id')
            ->paginate($limit);

        return response()->json($products);
    }

    public function showProduct(Product $product): JsonResponse
    {
        abort_unless($product->is_active && $product->store->status === 'approved', 404);
        $product->load(['store:id,store_name,description,address,latitude,longitude', 'category:id,name,slug', 'variants']);

        return response()->json(['data' => $product]);
    }
}
