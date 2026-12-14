<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::visible()
            ->with(['store', 'category'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->whereHas('wishlists', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('id')
            ->paginate(12);

        $wishlistedIds = $products->pluck('id')->all();

        return view('wishlist.index', compact('products', 'wishlistedIds'));
    }

    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $existing = Wishlist::where('user_id', $request->user()->id)->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();
            $wishlisted = false;
            $message = 'Produk dihapus dari wishlist.';
        } else {
            Wishlist::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);
            $wishlisted = true;
            $message = 'Produk disimpan ke wishlist.';
        }

        if ($request->expectsJson()) {
            return response()->json(['wishlisted' => $wishlisted, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
