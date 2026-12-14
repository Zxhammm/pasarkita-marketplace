<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Seller\BalanceController;
use App\Http\Controllers\Seller\ProductController as WebProductController;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\SalesReportService;
use App\Services\XlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SellerController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private SalesReportService $reports,
    ) {}

    public function products(Request $request): JsonResponse
    {
        return response()->json($request->user()->store->products()->with('category')->latest()->paginate(15));
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $data = $request->validate(WebProductController::rules());
        $data['store_id'] = $request->user()->store->id;
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);

        $product = Product::create($data);

        return response()->json(['message' => 'Produk ditambahkan.', 'data' => $product], 201);
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->store_id === $request->user()->store->id, 403);
        $data = $request->validate(WebProductController::rules());
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        if ($request->hasFile('image')) {
            WebProductController::deleteImage($product->image_url);
            $data['image_url'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);

        $product->update($data);

        return response()->json(['message' => 'Produk diperbarui.', 'data' => $product]);
    }

    public function destroyProduct(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->store_id === $request->user()->store->id, 403);
        WebProductController::deleteImage($product->image_url);
        $product->delete();

        return response()->json(['message' => 'Produk dihapus.']);
    }

    /** FR-SEL-02: Hanya tampilkan Nama Penerima, Alamat, No. HP, Daftar Barang, Nomor Resi. */
    public function orders(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $orders = Order::with('items')
            ->where('store_id', $request->user()->store->id)
            ->where('order_status', '!=', 'unpaid')
            ->when($status, fn ($q) => $q->where('order_status', $status))
            ->latest('id')
            ->paginate(15)
            ->through(fn (Order $o) => [
                'id' => $o->id,
                'order_code' => $o->orderCode(),
                'recipient_name' => $o->address_snapshot['recipient_name'] ?? null,
                'phone' => $o->address_snapshot['phone'] ?? null,
                'shipping_address' => $o->address_snapshot['full_address'] ?? null,
                'tracking_number' => $o->tracking_number,
                'courier' => $o->courier,
                'order_status' => $o->order_status,
                'subtotal' => (float) $o->subtotal,
                'shipping_cost' => (float) $o->shipping_cost,
                'items' => $o->items,
                'created_at' => $o->created_at,
            ]);

        return response()->json($orders);
    }

    public function shipOrder(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->store_id === $request->user()->store->id, 403);
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'min:6', 'max:100'],
            'courier' => ['nullable', 'string', 'max:50'],
        ]);

        $this->orders->ship($order, $data['tracking_number'], $data['courier'] ?? 'Kurir');

        return response()->json(['message' => 'Status pesanan diperbarui ke Dikirim.', 'data' => $order->fresh()]);
    }

    public function reports(Request $request): JsonResponse
    {
        $period = $request->query('period', 'monthly');
        $range = $this->reports->range($period, $request->query('date'), $request->query('start_date'), $request->query('end_date'));
        $data = $this->reports->report($request->user()->store, $range);

        return response()->json([
            'period' => $period,
            'range_label' => $range['label'],
            'summary' => $data['summary'],
            'products' => $data['products'],
            'orders' => $data['orders'],
        ]);
    }

    public function exportReport(Request $request): Response
    {
        $period = $request->query('period', 'monthly');
        $range = $this->reports->range($period, $request->query('date'), $request->query('start_date'), $request->query('end_date'));
        $store = $request->user()->store;
        $data = array_merge($this->reports->report($store, $range), compact('period', 'range', 'store'));
        $format = $request->query('format', 'pdf');
        $filename = 'laporan-penjualan-'.$range['start']->format('Ymd').'-'.$range['end']->format('Ymd');

        if ($format === 'xlsx' || $format === 'excel') {
            $rows = $data['orders']->map(fn ($o) => [
                $o->created_at->format('Y-m-d H:i'),
                $o->orderCode(),
                $o->address_snapshot['recipient_name'] ?? '-',
                $o->items->map(fn ($i) => $i->product_name_snapshot.' (x'.$i->quantity.')')->join('; '),
                (int) $o->items->sum('quantity'),
                $o->statusLabel(),
                (float) $o->subtotal,
                (float) $o->shipping_cost,
            ])->all();

            return response(
                XlsxExporter::generate('Laporan Penjualan', ['Tanggal', 'Kode Pesanan', 'Penerima', 'Daftar Produk', 'Total Item', 'Status', 'Subtotal (Rp)', 'Ongkir (Rp)'], $rows),
                200,
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
                ]
            );
        }

        return Pdf::loadView('seller.reports.pdf', $data)->setPaper('a4', 'portrait')->download($filename.'.pdf');
    }

    public function withdrawals(Request $request): JsonResponse
    {
        $store = $request->user()->store;

        return response()->json([
            'balance' => (float) $store->balance,
            'bank_name' => $store->bank_name,
            'bank_account' => $store->bank_account,
            'withdrawals' => $store->withdrawals()->latest('id')->paginate(15),
        ]);
    }

    public function requestWithdrawal(Request $request): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:'.config('marketplace.min_withdrawal')]]);
        $wd = BalanceController::requestWithdrawal($request->user()->store, (float) $data['amount']);

        return response()->json(['message' => 'Pengajuan penarikan dana dikirim.', 'data' => $wd], 201);
    }
}
