<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\Voucher;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** FR-BUY-01 & FR-BUY-02: Katalog, pencarian (nama/deskripsi/toko), filter harga/kota/stok, detail produk. */
class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $categorySlug = $request->query('category');
        $sort = $request->query('sort', 'latest');
        $minPrice = $request->filled('min_price') ? max(0, (int) $request->query('min_price')) : null;
        $maxPrice = $request->filled('max_price') ? max(0, (int) $request->query('max_price')) : null;
        $city = trim((string) $request->query('city'));
        $inStock = $request->boolean('in_stock');

        $category = $categorySlug ? Category::where('slug', $categorySlug)->first() : null;

        $products = Product::visible()
            ->with(['store', 'category'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereIn('order_status', ['processed', 'shipped', 'completed']))], 'quantity')
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('store', fn ($s) => $s->where('store_name', 'like', "%{$search}%"))))
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($minPrice !== null, fn ($q) => $q->where('price', '>=', $minPrice))
            ->when($maxPrice !== null, fn ($q) => $q->where('price', '<=', $maxPrice))
            ->when($city, fn ($q) => $q->whereHas('store', fn ($s) => $s->where('address', 'like', "%{$city}%")))
            ->when($inStock, fn ($q) => $q->where('stock', '>', 0))
            ->when($sort === 'price_asc', fn ($q) => $q->orderBy('price'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->when($sort === 'popular', fn ($q) => $q->orderByDesc('sold'))
            ->when($sort === 'rating', fn ($q) => $q->orderByDesc('reviews_avg_rating'))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Category::withCount(['products' => fn ($q) => $q->visible()])->orderBy('name')->get();

        $cities = Store::where('status', 'approved')->get()
            ->map(fn (Store $s) => $s->city())
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $bestSellerIds = Product::visible()
            ->withSum(['orderItems as sold' => fn ($q) => $q->whereHas('order', fn ($o) => $o->whereIn('order_status', ['processed', 'shipped', 'completed']))], 'quantity')
            ->orderByDesc('sold')->take(3)->get()->filter(fn ($p) => $p->sold > 0)->pluck('id')->all();

        $hasFilter = (bool) ($search || $category || $minPrice !== null || $maxPrice !== null || $city || $inStock);
        $showHero = ! $hasFilter && ! $request->has('page');

        $vouchers = $showHero
            ? Voucher::where('is_active', true)->where('valid_until', '>', now())->whereColumn('used_count', '<', 'quota')->latest()->take(2)->get()
            : collect();

        $wishlistedIds = auth()->check() && ! auth()->user()->isAdmin()
            ? auth()->user()->wishlists()->pluck('product_id')->all()
            : [];

        return view('home', compact(
            'products', 'categories', 'category', 'search', 'sort',
            'minPrice', 'maxPrice', 'city', 'cities', 'inStock', 'hasFilter',
            'bestSellerIds', 'showHero', 'vouchers', 'wishlistedIds'
        ));
    }

    public function show(Product $product, ShippingService $shipping): View
    {
        abort_unless($product->is_active && $product->store->status === 'approved', 404);
        $product->load(['store', 'category', 'images', 'variants', 'reviews.user']);

        $related = Product::visible()->with('store')->withAvg('reviews', 'rating')->withCount('reviews')
            ->where('id', '!=', $product->id)
            ->where(fn ($q) => $q->where('category_id', $product->category_id)->orWhere('store_id', $product->store_id))
            ->inRandomOrder()->take(4)->get();

        $isOwnProduct = auth()->check() && $product->store->user_id === auth()->id();
        $sold = $product->soldCount();
        $wishlisted = auth()->check() && auth()->user()->wishlists()->where('product_id', $product->id)->exists();
        $wishlistedIds = auth()->check() ? auth()->user()->wishlists()->pluck('product_id')->all() : [];

        $defaultAddress = null;
        $shippingEstimate = null;
        if (auth()->check() && ! auth()->user()->isAdmin()) {
            $defaultAddress = auth()->user()->defaultAddress()->first() ?? auth()->user()->addresses()->first();
            if ($defaultAddress) {
                $distanceKm = $shipping->distanceKm(
                    (float) $product->store->latitude,
                    (float) $product->store->longitude,
                    (float) $defaultAddress->latitude,
                    (float) $defaultAddress->longitude
                );
                $shippingEstimate = [
                    'distance_km' => $distanceKm,
                    'billable_kg' => $shipping->billableKg($product->weight_gram),
                    'cost' => $shipping->cost($distanceKm, $product->weight_gram),
                ];
            }
        }

        return view('products.show', compact(
            'product', 'related', 'isOwnProduct', 'sold',
            'wishlisted', 'wishlistedIds', 'defaultAddress', 'shippingEstimate'
        ));
    }

    public function store(Store $store): View
    {
        abort_unless($store->status === 'approved', 404);

        $products = $store->products()->where('is_active', true)
            ->with(['store', 'category'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->paginate(12);

        $wishlistedIds = auth()->check() ? auth()->user()->wishlists()->pluck('product_id')->all() : [];

        return view('stores.show', compact('store', 'products', 'wishlistedIds'));
    }
}
