<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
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
        $items = Cart::with(['product.store', 'product.category'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->filter(fn ($c) => $c->product);

        $groups = $items->groupBy(fn ($c) => $c->product->store_id);

        return view('cart.index', compact('groups', 'items'));
    }

    /** Tambah ke keranjang, tolak jika produk milik toko sendiri (proteksi self-purchase). */
    public static function addToCart($user, int $productId, int $quantity): Cart
    {
        $product = Product::with('store')->findOrFail($productId);

        if (! $product->is_active || $product->store->status !== 'approved') {
            throw ValidationException::withMessages(['product_id' => 'Produk tidak tersedia.']);
        }
        if ($product->store->user_id === $user->id) {
            throw ValidationException::withMessages(['product_id' => 'Anda tidak dapat membeli produk dari toko sendiri.']);
        }

        $cart = Cart::firstOrNew(['user_id' => $user->id, 'product_id' => $product->id]);
        $newQty = ($cart->exists ? $cart->quantity : 0) + $quantity;

        if ($newQty > $product->stock) {
            throw ValidationException::withMessages(['quantity' => "Stok tidak mencukupi. Tersedia {$product->stock}, di keranjang ".($cart->quantity ?? 0).'.']);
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
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $cart = self::addToCart($request->user(), $data['product_id'], $data['quantity']);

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

        if (isset($data['quantity']) && $data['quantity'] > $cart->product->stock) {
            $msg = "Stok tersedia hanya {$cart->product->stock}.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'quantity' => $cart->quantity], 422);
            }

            return back()->with('error', $msg);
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
            // Hanya centang produk yang masih aktif, stok > 0, dan tokonya approved
            $query->whereHas('product', fn ($p) => $p
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->whereHas('store', fn ($s) => $s->where('status', 'approved')));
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
