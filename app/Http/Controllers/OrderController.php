<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** FR-BUY-05 & FR-BUY-06: Riwayat pesanan, detail, batalkan, pesanan diterima. */
class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $base = Order::whereHas('transaction', fn ($q) => $q->where('user_id', $request->user()->id));

        $orders = (clone $base)
            ->with(['items', 'store', 'transaction'])
            ->when($status && array_key_exists($status, Order::statusLabels()), fn ($q) => $q->where('order_status', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = (clone $base)->selectRaw('order_status, COUNT(*) as total')->groupBy('order_status')->pluck('total', 'order_status');

        return view('orders.index', compact('orders', 'status', 'counts'));
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->transaction->user_id === $request->user()->id, 404);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);
        $order->load(['items.review', 'store', 'transaction.orders.store']);

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $this->orders->cancel($order);

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok dikembalikan.');
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $this->orders->complete($order);

        return back()->with('success', 'Terima kasih! Pesanan telah selesai.');
    }
}
