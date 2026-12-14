<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** FR-BUY-03: Keranjang dikelompokkan per toko, checkbox, ubah qty, hapus. */
class CartController extends Controller
{
    public function index(Request $request): View
    {
        $items = Cart::with(['product.store', 'product.category', 'variant'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->filter(fn ($c) => $c->product);

        $groups = $items->groupBy(fn ($c) => $c->product->store_id);

        return view('cart.index', compact('groups', 'items'));
    }

    /** Tambah ke keranjang, dukung varian warna/ukuran & tolak jika produk milik toko sendiri. */
    public static function addToCart($user, int $productId, int $quantity, ?int $variantId = null): Cart
    {
        $product = Product::with(['store', 'variants'])->findOrFail($productId);

        if (! $product->is_active || $product->store->status !== 'approved') {
            throw ValidationException::withMessages(['product_id' => 'Produk tidak tersedia.']);
        }
        if ($product->store->user_id === $user->id) {
            throw ValidationException::withMessages(['product_id' => 'Anda tidak dapat membeli produk dari toko sendiri.']);
        }

        $variant = null;
        if ($product->variants->isNotEmpty()) {
            if ($variantId) {
                $variant = $product->variants->firstWhere('id', $variantId);
                if (! $variant) {
                    throw ValidationException::withMessages(['variant_id' => 'Varian produk tidak valid.']);
                }
            } else {
                $variant = $product->variants->firstWhere('stock', '>', 0) ?? $product->variants->first();
            }
        } elseif ($variantId) {
            throw ValidationException::withMessages(['variant_id' => 'Produk ini tidak memiliki varian.']);
        }

        $availableStock = $variant ? (int) $variant->stock : (int) $product->stock;
        $cart = Cart::firstOrNew([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
        ]);
        $newQty = ($cart->exists ? $cart->quantity : 0) + $quantity;

        if ($newQty > $availableStock) {
            $label = $variant ? " ({$variant->label()})" : '';
            throw ValidationException::withMessages(['quantity' => "Stok{$label} tidak mencukupi. Tersedia {$availableStock}, di keranjang ".($cart->quantity ?? 0).'.']);
        }

        $cart->quantity = $newQty;
        $cart->is_selected = true;
        $cart->save();

        return $cart;
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $cart = self::addToCart($request->user(), $data['product_id'], $data['quantity'], $data['variant_id'] ?? null);

        if ($request->input('buy_now')) {
            // Beli langsung: hanya produk ini yang dicentang lalu langsung ke halaman checkout
            Cart::where('user_id', $request->user()->id)->where('id', '!=', $cart->id)->update(['is_selected' => false]);
            $cart->update(['is_selected' => true]);

            return redirect()->route('checkout');
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Produk ditambahkan ke keranjang.', 'cart_count' => $request->user()->cartCount()]);
        }

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, Cart $cart): JsonResponse|RedirectResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'is_selected' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['quantity'])) {
            $maxStock = $cart->availableStock();
            if ($data['quantity'] > $maxStock) {
                $msg = "Stok tersedia hanya {$maxStock}.";
                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg, 'quantity' => $cart->quantity], 422);
                }

                return back()->with('error', $msg);
            }
        }

        $cart->update($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'OK', 'cart' => $cart, 'cart_count' => $request->user()->cartCount()]);
        }

        return back();
    }

    public function selectAll(Request $request): JsonResponse
    {
        $data = $request->validate([
            'is_selected' => ['required', 'boolean'],
            'store_id' => ['nullable', 'integer'],
        ]);

        $query = Cart::where('user_id', $request->user()->id)
            ->when($data['store_id'] ?? null, fn ($q, $storeId) => $q->whereHas('product', fn ($p) => $p->where('store_id', $storeId)));

        if ($data['is_selected']) {
            // Hanya centang produk/varian yang masih aktif, stok > 0, dan tokonya approved
            $query->whereHas('product', fn ($p) => $p
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->whereHas('store', fn ($s) => $s->where('status', 'approved')))
                ->where(fn ($w) => $w->whereNull('variant_id')->orWhereHas('variant', fn ($v) => $v->where('stock', '>', 0)));
        }

        $query->update(['is_selected' => $data['is_selected']]);

        return response()->json(['message' => 'OK']);
    }

    public function destroy(Request $request, Cart $cart): JsonResponse|RedirectResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);
        $cart->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Item dihapus.', 'cart_count' => $request->user()->cartCount()]);
        }

        return back()->with('success', 'Item dihapus dari keranjang.');
    }
}
