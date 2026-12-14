<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
            'variants' => ['nullable', 'array', 'max:40'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.color' => ['nullable', 'string', 'max:60'],
            'variants.*.size' => ['nullable', 'string', 'max:40'],
            'variants.*.price' => ['required', 'numeric', 'min:100', 'max:999999999'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'variants.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
        return view('seller.products.form', [
            'product' => new Product(['is_active' => true, 'weight_gram' => 100]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['store_id'] = $request->user()->store->id;

        if ($request->hasFile('image')) {
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        $variantRows = $data['variants'] ?? [];
        unset($data['image'], $data['gallery'], $data['variants']);

        DB::transaction(function () use ($request, $data, $variantRows) {
            $product = Product::create($data);
            $this->storeGallery($request, $product);
            $this->syncVariants($request, $product, $variantRows);
        });

        return redirect()->route('seller.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Request $request, Product $product): View
    {
        $this->own($request, $product);
        $product->load(['images', 'variants']);

        return view('seller.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->own($request, $product);
        $data = $this->validateProduct($request);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            self::deleteImage($product->image_url);
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        $variantRows = $data['variants'] ?? [];
        unset($data['image'], $data['gallery'], $data['variants']);

        DB::transaction(function () use ($request, $product, $data, $variantRows) {
            $product->update($data);
            $this->storeGallery($request, $product);
            $this->syncVariants($request, $product, $variantRows);
        });

        return redirect()->route('seller.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    private function validateProduct(Request $request): array
    {
        $data = $request->validate(self::rules());
        foreach ($data['variants'] ?? [] as $idx => $row) {
            $color = trim((string) ($row['color'] ?? ''));
            $size = trim((string) ($row['size'] ?? ''));
            if ($color === '' && $size === '') {
                throw ValidationException::withMessages([
                    "variants.{$idx}.color" => 'Setiap varian wajib mengisi minimal Warna atau Ukuran.',
                ]);
            }
        }

        return $data;
    }

    private function syncVariants(Request $request, Product $product, array $variantRows): void
    {
        if (empty($variantRows)) {
            foreach ($product->variants as $old) {
                self::deleteImage($old->image_url);
            }
            $product->variants()->delete();

            return;
        }

        $keptIds = [];
        foreach ($variantRows as $idx => $row) {
            $color = trim((string) ($row['color'] ?? '')) ?: null;
            $size = trim((string) ($row['size'] ?? '')) ?: null;

            $variant = ! empty($row['id'])
                ? ProductVariant::where('product_id', $product->id)->whereKey($row['id'])->first()
                : null;

            $imgPath = $variant?->image_url;
            if ($request->hasFile("variants.{$idx}.image")) {
                self::deleteImage($imgPath);
                $imgPath = $request->file("variants.{$idx}.image")->store('products/variants', 'public');
            }

            $payload = [
                'color' => $color,
                'size' => $size,
                'price' => $row['price'],
                'stock' => $row['stock'],
                'image_url' => $imgPath,
            ];

            if ($variant) {
                $variant->update($payload);
            } else {
                $variant = $product->variants()->create($payload);
            }
            $keptIds[] = $variant->id;
        }

        $toDelete = $product->variants()->whereNotIn('id', $keptIds)->get();
        foreach ($toDelete as $removed) {
            self::deleteImage($removed->image_url);
            $removed->delete();
        }

        $product->syncFromVariants(true);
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
