<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Notifications\MarketplaceNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private PaymentService $payment) {}

    /** Batalkan pesanan (hanya saat masih menunggu pembayaran) -> seluruh transaksi induk dibatalkan + rollback stok. */
    public function cancel(Order $order): void
    {
        $trx = $order->transaction;
        if ($order->order_status !== 'unpaid' || $trx->payment_status !== 'pending') {
            throw ValidationException::withMessages(['order' => 'Pesanan hanya dapat dibatalkan saat status Menunggu Pembayaran.']);
        }
        $this->payment->markFailed($trx, 'cancelled');
    }

    /** Pembeli menekan "Pesanan Diterima": completed + saldo escrow masuk ke toko + notifikasi penjual. */
    public function complete(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($order->order_status !== 'shipped') {
                throw ValidationException::withMessages(['order' => 'Pesanan hanya dapat diselesaikan saat status Dikirim.']);
            }
            $order->update(['order_status' => 'completed', 'completed_at' => now()]);
            Store::whereKey($order->store_id)->lockForUpdate()->first()->increment('balance', $order->subtotal);
        });

        $order->load('store.user');
        MarketplaceNotification::sendSafely($order->store->user, new MarketplaceNotification(
            'Pesanan Selesai — Saldo Cair',
            "Pesanan {$order->orderCode()} telah diterima pembeli. Dana sebesar ".rupiah($order->subtotal).' telah masuk ke saldo toko Anda.',
            route('seller.balance'),
            'wallet',
            true
        ));
    }

    /** Penjual mengirim barang: processed -> shipped, wajib nomor resi + notifikasi pembeli. */
    public function ship(Order $order, string $trackingNumber, ?string $courier = null): void
    {
        if ($order->order_status !== 'processed') {
            throw ValidationException::withMessages(['order' => 'Hanya pesanan berstatus Diproses yang dapat dikirim.']);
        }
        $order->update([
            'order_status' => 'shipped',
            'tracking_number' => trim($trackingNumber),
            'courier' => $courier,
            'shipped_at' => now(),
        ]);

        $order->load(['transaction.user', 'store']);
        MarketplaceNotification::sendSafely($order->transaction->user, new MarketplaceNotification(
            'Pesanan Dikirim',
            "Pesanan {$order->orderCode()} dari {$order->store->store_name} telah dikirim via ".($courier ?: 'Kurir').' dengan nomor resi '.$order->tracking_number.'.',
            route('orders.show', $order),
            'truck',
            true
        ));
    }

    /** Penjual memperbaiki nomor resi / kurir bila salah ketik saat status masih shipped. */
    public function updateTracking(Order $order, string $trackingNumber, string $courier): void
    {
        if ($order->order_status !== 'shipped') {
            throw ValidationException::withMessages(['tracking_number' => 'Nomor resi hanya dapat diubah saat status pesanan Dikirim.']);
        }
        $order->update([
            'tracking_number' => trim($trackingNumber),
            'courier' => trim($courier),
        ]);

        $order->load(['transaction.user', 'store']);
        MarketplaceNotification::sendSafely($order->transaction->user, new MarketplaceNotification(
            'Pembaruan Nomor Resi',
            "Penjual {$order->store->store_name} memperbarui nomor resi {$order->orderCode()} menjadi {$order->courier} · {$order->tracking_number}.",
            route('orders.show', $order),
            'truck',
            false
        ));
    }

    /** Penjual membatalkan pesanan yang belum dikirim (status processed) dengan alasan + rollback stok. */
    public function cancelBySeller(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::with('items')->whereKey($order->id)->lockForUpdate()->first();
            if ($order->order_status !== 'processed') {
                throw ValidationException::withMessages(['cancel_reason' => 'Hanya pesanan berstatus Diproses yang dapat dibatalkan penjual.']);
            }

            $order->update([
                'order_status' => 'cancelled',
                'cancel_reason' => trim($reason),
            ]);

            // Kembalikan stok produk & varian yang dibeli
            $qtyByProduct = [];
            $qtyByVariant = [];
            foreach ($order->items as $item) {
                if ($item->product_id) {
                    $qtyByProduct[$item->product_id] = ($qtyByProduct[$item->product_id] ?? 0) + $item->quantity;
                }
                if ($item->variant_id) {
                    $qtyByVariant[$item->variant_id] = ($qtyByVariant[$item->variant_id] ?? 0) + $item->quantity;
                }
            }
            if ($qtyByVariant) {
                $variants = ProductVariant::whereIn('id', array_keys($qtyByVariant))->lockForUpdate()->get();
                foreach ($variants as $variant) {
                    $variant->increment('stock', $qtyByVariant[$variant->id]);
                }
            }
            if ($qtyByProduct) {
                $products = Product::whereIn('id', array_keys($qtyByProduct))->lockForUpdate()->get();
                foreach ($products as $p) {
                    $p->increment('stock', $qtyByProduct[$p->id]);
                }
            }
        });

        $order->load(['transaction.user', 'store']);
        MarketplaceNotification::sendSafely($order->transaction->user, new MarketplaceNotification(
            'Pesanan Dibatalkan Penjual',
            "Pesanan {$order->orderCode()} dari {$order->store->store_name} dibatalkan oleh penjual. Alasan: {$order->cancel_reason}. Dana akan diproses pengembaliannya oleh admin.",
            route('orders.show', $order),
            'x-circle',
            true
        ));
    }
}
