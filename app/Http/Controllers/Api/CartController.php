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
        $items = Cart::with(['product.store:id,store_name,address,status', 'product.category:id,name', 'variant'])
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
                    'variant_id' => $c->variant_id,
                    'variant_label' => $c->variant?->label(),
                    'name' => $c->product->name,
                    'price' => $c->unitPrice(),
                    'weight_gram' => $c->product->weight_gram,
                    'stock' => $c->availableStock(),
                    'image' => $c->displayImage(),
                    'quantity' => $c->quantity,
                    'is_selected' => $c->is_selected,
                    'subtotal' => $c->unitPrice() * $c->quantity,
                ]),
            ];
        })->values();

        return response()->json(['data' => $grouped]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $cart = WebCartController::addToCart($request->user(), $data['product_id'], $data['quantity'], $data['variant_id'] ?? null);

        return response()->json(['message' => 'Produk ditambahkan ke keranjang.', 'data' => $cart->load(['product', 'variant'])], 201);
    }

    public function update(Request $request, Cart $cart): JsonResponse
    {
        abort_unless($cart->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:999'],
            'is_selected' => ['sometimes', 'boolean'],
        ]);

        $maxStock = $cart->availableStock();
        if (isset($data['quantity']) && $data['quantity'] > $maxStock) {
            return response()->json(['message' => "Stok tersedia hanya {$maxStock}."], 422);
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
