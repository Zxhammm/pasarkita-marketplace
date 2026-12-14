<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** FR-SEL-01: CRUD produk & stok milik toko sendiri. */
class ProductController extends Controller
{
    public static function rules(bool $imageRequired = false): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:100', 'max:999999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'weight_gram' => ['required', 'integer', 'min:1', 'max:100000'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery' => ['nullable', 'array', 'max:5'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function own(Request $request, Product $product): void
    {
        abort_unless($product->store_id === $request->user()->store->id, 403, 'Produk ini bukan milik toko Anda.');
    }

    public function index(Request $request): View
    {
        $store = $request->user()->store;
        $search = $request->query('search');
        $filter = $request->query('filter');

        $products = $store->products()->with('category')
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($filter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($filter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($filter === 'low', fn ($q) => $q->where('stock', '<=', 5))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('seller.products.index', compact('products', 'search', 'filter'));
    }

    public function create(): View
    {
        return view('seller.products.form', ['product' => new Product(['is_active' => true, 'weight_gram' => 100]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(self::rules());
        $data['is_active'] = $request->boolean('is_active');
        $data['store_id'] = $request->user()->store->id;

        if ($request->hasFile('image')) {
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image'], $data['gallery']);

        $product = Product::create($data);
        $this->storeGallery($request, $product);

        return redirect()->route('seller.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Request $request, Product $product): View
    {
        $this->own($request, $product);
        $product->load('images');

        return view('seller.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->own($request, $product);
        $data = $request->validate(self::rules());
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            self::deleteImage($product->image_url);
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image'], $data['gallery']);

        $product->update($data);
        $this->storeGallery($request, $product);

        return redirect()->route('seller.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        $this->own($request, $product);
        abort_unless($image->product_id === $product->id, 404);
        self::deleteImage($image->image_url);
        $image->delete();

        return back()->with('success', 'Foto galeri dihapus.');
    }

    private function storeGallery(Request $request, Product $product): void
    {
        if (! $request->hasFile('gallery')) {
            return;
        }
        $nextOrder = (int) $product->images()->max('sort_order') + 1;
        foreach ($request->file('gallery') as $file) {
            $product->images()->create([
                'image_url' => $file->store('products/gallery', 'public'),
                'sort_order' => $nextOrder++,
            ]);
        }
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $this->own($request, $product);
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', $product->is_active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->own($request, $product);
        self::deleteImage($product->image_url);
        $product->delete(); // order_items.product_id otomatis NULL (riwayat tetap aman via snapshot)

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public static function deleteImage(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http', '/'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
