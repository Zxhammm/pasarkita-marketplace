<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\BecomeSellerController;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
        private OrderService $orders,
    ) {}

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => ['nullable', 'integer'],
            'voucher_code' => ['nullable', 'string', 'max:30'],
            'cart_item_ids' => ['nullable', 'array'],
            'cart_item_ids.*' => ['integer'],
        ]);

        $user = $request->user();
        $address = isset($data['address_id']) ? $user->addresses()->whereKey($data['address_id'])->first() : null;
        $items = $this->checkout->selectedItems($user, $data['cart_item_ids'] ?? null);

        return response()->json($this->checkout->preview($user, $items, $address, $data['voucher_code'] ?? null));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'voucher_code' => ['nullable', 'string', 'max:30'],
            'payment_method' => ['required', 'string'],
            'cart_item_ids' => ['nullable', 'array'],
            'cart_item_ids.*' => ['integer'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $address = $user->addresses()->whereKey($data['address_id'])->firstOrFail();
        $cartIds = $data['cart_item_ids'] ?? $this->checkout->selectedItems($user)->pluck('id')->all();

        $trx = $this->checkout->checkout($user, $cartIds, $address, $data['payment_method'], $data['voucher_code'] ?? null, $data['notes'] ?? []);

        return response()->json(['message' => 'Checkout berhasil.', 'data' => $trx], 201);
    }

    public function showTransaction(Request $request, string $invoice): JsonResponse
    {
        $trx = Transaction::findBySlug($invoice) ?? Transaction::where('invoice_number', $invoice)->first();
        abort_unless($trx && $trx->user_id === $request->user()->id, 404);

        return response()->json(['data' => $trx->load(['orders.items', 'orders.store:id,store_name,address', 'voucher:id,code'])]);
    }

    public function orders(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $orders = Order::with(['items', 'store:id,store_name', 'transaction:id,invoice_number,payment_status'])
            ->whereHas('transaction', fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($status, fn ($q) => $q->where('order_status', $status))
            ->latest('id')
            ->paginate(15);

        return response()->json($orders);
    }

    public function cancelOrder(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->transaction->user_id === $request->user()->id, 404);
        $this->orders->cancel($order);

        return response()->json(['message' => 'Pesanan dibatalkan dan stok dikembalikan.', 'data' => $order->fresh()]);
    }

    public function confirmOrder(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->transaction->user_id === $request->user()->id, 404);
        $this->orders->complete($order);

        return response()->json(['message' => 'Pesanan diterima dan diselesaikan.', 'data' => $order->fresh()]);
    }

    public function applyStore(Request $request): JsonResponse
    {
        $user = $request->user();
        $store = $user->store;
        if ($store && in_array($store->status, ['pending', 'approved', 'suspended'], true)) {
            return response()->json(['message' => 'Anda sudah memiliki pengajuan atau toko terdaftar.'], 422);
        }

        $data = $request->validate(BecomeSellerController::rules($store));
        $data['status'] = 'pending';

        if ($store) {
            $store->update($data);
        } else {
            $store = $user->store()->create($data);
        }

        return response()->json(['message' => 'Pengajuan buka toko berhasil dikirim.', 'data' => $store], 201);
    }
}
