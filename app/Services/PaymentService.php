<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Notifications\MarketplaceNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\CoreApi;
use Midtrans\Transaction as MidtransTransaction;

/**
 * Integrasi Midtrans (Sandbox/Production) + mode simulasi lokal.
 * - Mode simulasi diblokir otomatis di APP_ENV=production.
 * - Mendukung sinkronisasi status manual (Cek Status) & pembatalan ke Midtrans saat order dibatalkan.
 */
class PaymentService
{
    public function isMidtransEnabled(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    public function simulationAllowed(): bool
    {
        return ! app()->isProduction() && (bool) config('marketplace.payment_simulation', true);
    }

    private function bootMidtrans(): void
    {
        MidtransConfig::$serverKey = config('services.midtrans.server_key');
        MidtransConfig::$isProduction = config('services.midtrans.is_production');
    }

    public function methods(): array
    {
        return collect(config('marketplace.payment_methods'))
            ->map(fn ($m, $code) => ['code' => $code, 'label' => $m['label'], 'group' => $m['group']])
            ->values()
            ->all();
    }

    public function createCharge(Transaction $trx): void
    {
        $method = config('marketplace.payment_methods.'.$trx->payment_method);
        $details = null;
        $reference = null;

        if ($this->isMidtransEnabled()) {
            try {
                $this->bootMidtrans();

                $params = [
                    'transaction_details' => [
                        'order_id' => $trx->invoiceSlug(),
                        'gross_amount' => (int) round((float) $trx->grand_total),
                    ],
                    'customer_details' => [
                        'first_name' => $trx->user->displayName(),
                        'email' => $trx->user->email,
                        'phone' => $trx->user->phone,
                    ],
                    'custom_expiry' => [
                        'expiry_duration' => config('marketplace.payment_expiry_hours') * 60,
                        'unit' => 'minute',
                    ],
                ];

                if ($method['type'] === 'bank_transfer') {
                    $params['payment_type'] = 'bank_transfer';
                    $params['bank_transfer'] = ['bank' => $method['bank']];
                } elseif ($method['type'] === 'qris') {
                    $params['payment_type'] = 'qris';
                } else {
                    $params['payment_type'] = 'gopay';
                }

                $res = CoreApi::charge($params);
                $reference = $res->transaction_id ?? null;
                $details = ['mode' => 'midtrans'];
                if (! empty($res->va_numbers)) {
                    $details['va_number'] = $res->va_numbers[0]->va_number;
                    $details['bank'] = $res->va_numbers[0]->bank;
                }
                if (! empty($res->actions)) {
                    foreach ($res->actions as $action) {
                        $details['actions'][$action->name] = $action->url;
                    }
                }
                if (isset($res->qr_string)) {
                    $details['qr_string'] = $res->qr_string;
                }
            } catch (\Throwable $e) {
                Log::warning('Midtrans charge gagal, beralih ke mode simulasi: '.$e->getMessage());
            }
        }

        if (! $details) {
            $reference = 'SIM-'.strtoupper(bin2hex(random_bytes(5)));
            $details = ['mode' => 'simulation'];
            if ($method['type'] === 'bank_transfer') {
                $prefix = ['bca' => '12345', 'bni' => '98810', 'bri' => '26215'][$method['bank']] ?? '88000';
                $details['bank'] = $method['bank'];
                $details['va_number'] = $prefix.str_pad((string) $trx->user_id, 4, '0', STR_PAD_LEFT).random_int(100000, 999999);
            } else {
                $details['qr_string'] = '00020101021226370011ID.PASARKITA0215'.$trx->invoiceSlug().'5406'.(int) $trx->grand_total.'5802ID5909PASARKITA6304SIM1';
            }
        }

        $trx->update(['payment_reference' => $reference, 'payment_details' => $details]);
    }

    /** Sinkronisasi status langsung ke Midtrans API (jika webhook terlambat/terblokir). */
    public function syncStatus(Transaction $trx): array
    {
        if ($trx->payment_status !== 'pending') {
            return ['ok' => true, 'payment_status' => $trx->payment_status, 'message' => 'Status saat ini: '.$trx->statusLabel()];
        }

        if ($trx->expires_at->isPast()) {
            $this->markFailed($trx, 'expired');

            return ['ok' => true, 'payment_status' => 'expired', 'message' => 'Tagihan sudah melewati batas waktu bayar.'];
        }

        if (! $this->isMidtransEnabled() || ($trx->payment_details['mode'] ?? 'simulation') !== 'midtrans') {
            return ['ok' => true, 'payment_status' => $trx->payment_status, 'message' => 'Transaksi dalam mode simulasi lokal.'];
        }

        try {
            $this->bootMidtrans();
            $res = MidtransTransaction::status($trx->invoiceSlug());
            $status = $res->transaction_status ?? '';
            $fraud = $res->fraud_status ?? 'accept';

            $this->applyMidtransStatus($trx, $status, $fraud);
            $fresh = $trx->fresh();

            return ['ok' => true, 'payment_status' => $fresh->payment_status, 'message' => 'Status tersinkronisasi: '.$fresh->statusLabel()];
        } catch (\Throwable $e) {
            Log::warning('Midtrans syncStatus gagal: '.$e->getMessage());

            return ['ok' => false, 'payment_status' => $trx->payment_status, 'message' => 'Belum dapat menghubungi server Midtrans.'];
        }
    }

    /** Pembayaran sukses: transaksi paid, semua sub-pesanan masuk antrean penjual (processed) + kirim notifikasi. */
    public function markPaid(Transaction $trx): bool
    {
        $updated = DB::transaction(function () use ($trx) {
            $trx = Transaction::whereKey($trx->id)->lockForUpdate()->first();
            if ($trx->payment_status !== 'pending') {
                return false;
            }
            $trx->update(['payment_status' => 'paid', 'paid_at' => now()]);
            $trx->orders()->where('order_status', 'unpaid')->update(['order_status' => 'processed']);

            return true;
        });

        if ($updated) {
            $trx->load(['user', 'orders.store.user']);
            MarketplaceNotification::sendSafely($trx->user, new MarketplaceNotification(
                'Pembayaran Lunas',
                "Pembayaran untuk {$trx->invoice_number} sebesar ".rupiah($trx->grand_total).' telah terkonfirmasi. Pesanan Anda sedang diproses penjual.',
                route('payment.show', $trx->invoiceSlug()),
                'check-circle',
                true
            ));

            foreach ($trx->orders as $order) {
                MarketplaceNotification::sendSafely($order->store->user, new MarketplaceNotification(
                    'Pesanan Baru Masuk',
                    "Pesanan {$order->orderCode()} senilai ".rupiah($order->subtotal).' sudah dibayar dan siap dikemas.',
                    route('seller.orders.show', $order),
                    'truck',
                    true
                ));
            }
        }

        return $updated;
    }

    /**
     * Pembayaran expired / failed / cancelled: batalkan sub-pesanan,
     * kembalikan stok produk (stock rollback), kuota voucher, dan cancel ke Midtrans jika aktif.
     */
    public function markFailed(Transaction $trx, string $status): bool
    {
        if (! in_array($status, ['expired', 'failed', 'cancelled'], true)) {
            return false;
        }

        $updated = DB::transaction(function () use ($trx, $status) {
            $trx = Transaction::with('orders.items')->whereKey($trx->id)->lockForUpdate()->first();
            if ($trx->payment_status !== 'pending') {
                return false;
            }

            $trx->update(['payment_status' => $status]);

            $qtyByProduct = [];
            $qtyByVariant = [];
            foreach ($trx->orders as $order) {
                foreach ($order->items as $item) {
                    if ($item->product_id) {
                        $qtyByProduct[$item->product_id] = ($qtyByProduct[$item->product_id] ?? 0) + $item->quantity;
                    }
                    if ($item->variant_id) {
                        $qtyByVariant[$item->variant_id] = ($qtyByVariant[$item->variant_id] ?? 0) + $item->quantity;
                    }
                }
                $order->update(['order_status' => 'cancelled']);
            }

            if ($qtyByVariant) {
                $variants = ProductVariant::whereIn('id', array_keys($qtyByVariant))->lockForUpdate()->get();
                foreach ($variants as $variant) {
                    $variant->increment('stock', $qtyByVariant[$variant->id]);
                }
            }
            if ($qtyByProduct) {
                $products = Product::whereIn('id', array_keys($qtyByProduct))->lockForUpdate()->get();
                foreach ($products as $product) {
                    $product->increment('stock', $qtyByProduct[$product->id]);
                }
            }

            if ($trx->voucher_id) {
                Voucher::whereKey($trx->voucher_id)->where('used_count', '>', 0)->decrement('used_count');
            }

            return true;
        });

        if ($updated && $status === 'cancelled' && $this->isMidtransEnabled() && ($trx->payment_details['mode'] ?? null) === 'midtrans') {
            try {
                $this->bootMidtrans();
                MidtransTransaction::cancel($trx->invoiceSlug());
            } catch (\Throwable $e) {
                Log::warning('Midtrans cancel gagal: '.$e->getMessage());
            }
        }

        return $updated;
    }

    public function simulate(Transaction $trx, string $action): bool
    {
        if (! $this->simulationAllowed()) {
            return false;
        }

        return $action === 'paid' ? $this->markPaid($trx) : $this->markFailed($trx, $action);
    }

    /** Verifikasi signature Midtrans: sha512(order_id + status_code + gross_amount + server_key). */
    public function verifySignature(array $payload): bool
    {
        $expected = hash('sha512',
            ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').config('services.midtrans.server_key')
        );

        return hash_equals($expected, (string) ($payload['signature_key'] ?? ''));
    }

    private function applyMidtransStatus(Transaction $trx, string $status, string $fraud = 'accept'): void
    {
        match (true) {
            $status === 'settlement', ($status === 'capture' && $fraud === 'accept') => $this->markPaid($trx),
            $status === 'expire' => $this->markFailed($trx, 'expired'),
            $status === 'cancel' => $this->markFailed($trx, 'cancelled'),
            in_array($status, ['deny', 'failure'], true) => $this->markFailed($trx, 'failed'),
            default => null,
        };
    }

    public function handleNotification(array $payload): array
    {
        if (! $this->isMidtransEnabled() || ! $this->verifySignature($payload)) {
            return ['ok' => false, 'message' => 'Invalid signature'];
        }

        $trx = Transaction::findBySlug($payload['order_id'] ?? '');
        if (! $trx) {
            return ['ok' => false, 'message' => 'Transaction not found'];
        }

        $this->applyMidtransStatus($trx, $payload['transaction_status'] ?? '', $payload['fraud_status'] ?? 'accept');

        return ['ok' => true, 'message' => 'OK', 'payment_status' => $trx->fresh()->payment_status];
    }
}
