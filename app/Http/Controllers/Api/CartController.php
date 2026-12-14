<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\CartController as WebCartController;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /** Ambil isi keranjang yang sudah dikelompokkan (grouped) per store_id. */
    public function index(Request $request): JsonResponse
    {
        $items = Cart::with(['product.store:id,store_name,address,status', 'product.category:id,name'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->filter(fn ($c) => $c->product);

        $grouped = $items->groupBy(fn ($c) => $c->product->store_id)->map(function ($storeItems, $storeId) {
            $store = $storeItems->first()->product->store;

            return [
                'store_id' => (int) $storeId,
                'store_name' => $store->store_name,
                'store_address' => $store->address,
                'items' => $storeItems->values()->map(fn ($c) => [
                    'id' => $c->id,
                    'product_id' => $c->product_id,
                    'name' => $c->product->name,
                    'price' => (float) $c->product->price,
                    'weight_gram' => $c->product->weight_gram,
                    'stock' => $c->product->stock,
                    'image' => $c->product->image,
                    'quantity' => $c->quantity,
                    'is_selected' => $c->is_selected,
                    'subtotal' => (float) $c->product->price * $c->quantity,
                ]),
            ];
        })->values();

        return response()->json(['data' => $grouped]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $cart = WebCartController::addToCart($request->user(), $data['product_id'], $data['quantity']);

        return response()->json(['message' => 'Produk ditambahkan ke keranjang.', 'data' => $cart->load('product')], 201);
    }

    public function update(Request $request, Cart $cart): JsonResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'is_selected' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['quantity']) && $data['quantity'] > $cart->product->stock) {
            return response()->json(['message' => "Stok tersedia hanya {$cart->product->stock}."], 422);
        }

        $cart->update($data);

        return response()->json(['message' => 'Keranjang diperbarui.', 'data' => $cart]);
    }

    public function destroy(Request $request, Cart $cart): JsonResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);
        $cart->delete();

        return response()->json(['message' => 'Item dihapus dari keranjang.']);
    }
}
