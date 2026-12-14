<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FR-SEL-02 & FR-SEL-03: Pesanan masuk khusus toko sendiri.
 * Data pembeli dibatasi: nama penerima, alamat, no. HP, barang, resi (dari address_snapshot).
 */
class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->store_id === $request->user()->store->id, 404);
    }

    public function index(Request $request): View
    {
        $store = $request->user()->store;
        $status = $request->query('status', 'processed');
        $search = $request->query('search');

        $base = Order::where('store_id', $store->id)->where('order_status', '!=', 'unpaid');

        $orders = (clone $base)->with('items')
            ->when($status !== 'all', fn ($q) => $q->where('order_status', $status))
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('tracking_number', 'like', "%{$search}%")
                ->orWhere('address_snapshot', 'like', "%{$search}%")
                ->orWhere('id', ltrim(str_ireplace('ORD-', '', $search), '0') ?: 0)))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $counts = (clone $base)->selectRaw('order_status, COUNT(*) as total')->groupBy('order_status')->pluck('total', 'order_status');

        return view('seller.orders.index', compact('orders', 'status', 'counts', 'search'));
    }

    public function show(Request $request, Order $order): View
    {
        $this->own($request, $order);
        abort_if($order->order_status === 'unpaid', 404);
        $order->load('items');

        return view('seller.orders.show', compact('order'));
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $this->own($request, $order);
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'min:6', 'max:100'],
            'courier' => ['required', 'string', 'max:50'],
        ], ['tracking_number.required' => 'Nomor resi wajib diisi sebelum mengirim pesanan.']);

        $this->orders->ship($order, $data['tracking_number'], $data['courier']);

        return back()->with('success', 'Pesanan '.$order->orderCode().' ditandai Dikirim.');
    }

    public function updateTracking(Request $request, Order $order): RedirectResponse
    {
        $this->own($request, $order);
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'min:6', 'max:100'],
            'courier' => ['required', 'string', 'max:50'],
        ]);

        $this->orders->updateTracking($order, $data['tracking_number'], $data['courier']);

        return back()->with('success', 'Nomor resi pesanan '.$order->orderCode().' berhasil diperbarui.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->own($request, $order);
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], ['cancel_reason.required' => 'Alasan pembatalan wajib diisi.']);

        $this->orders->cancelBySeller($order, $data['cancel_reason']);

        return back()->with('success', 'Pesanan '.$order->orderCode().' dibatalkan dan stok produk telah dikembalikan.');
    }
}
