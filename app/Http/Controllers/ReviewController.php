<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order, OrderItem $orderItem): RedirectResponse
    {
        abort_unless($order->transaction->user_id === $request->user()->id, 403);
        abort_unless($orderItem->order_id === $order->id, 404);

        if ($order->order_status !== 'completed') {
            return back()->with('error', 'Ulasan hanya dapat ditulis setelah pesanan selesai.');
        }

        if (! $orderItem->product_id) {
            return back()->with('error', 'Produk ini sudah tidak tersedia untuk diulas.');
        }

        if ($orderItem->review()->exists()) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk produk ini.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            'user_id' => $request->user()->id,
            'product_id' => $orderItem->product_id,
            'order_item_id' => $orderItem->id,
            'rating' => $data['rating'],
            'comment' => isset($data['comment']) ? trim($data['comment']) : null,
        ]);

        $order->load('store.user');
        $order->store->user?->notify(new MarketplaceNotification(
            'Ulasan Baru (★ '.$data['rating'].'/5)',
            $request->user()->displayName()." mengulas \"{$orderItem->product_name_snapshot}\": ".($data['comment'] ?: 'Tanpa komentar.'),
            route('products.show', $orderItem->product_id),
            'star',
            false
        ));

        return back()->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim.');
    }
}
