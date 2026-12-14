<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private ShippingService $shipping,
        private PaymentService $payment,
    ) {}

    /** Ambil item keranjang yang akan di-checkout (berdasarkan id, atau yang dicentang). */
    public function selectedItems(User $user, ?array $cartIds = null): Collection
    {
        $query = Cart::with(['product.store', 'product.category', 'variant'])->where('user_id', $user->id);

        if ($cartIds) {
            $query->whereIn('id', $cartIds);
        } else {
            $query->where('is_selected', true);
        }

        return $query->get()->filter(fn (Cart $c) => $c->product !== null);
    }

    /**
     * Hitung ringkasan checkout: subtotal & ongkir per toko, diskon voucher, grand total.
     *
     * @param  Collection<int, Cart>  $items
     * @param  array<int|string, string>  $shippingServices  Pilihan layanan (hemat|reguler|express) per store_id
     */
    public function preview(User $user, Collection $items, ?UserAddress $address, ?string $voucherCode = null, array $shippingServices = []): array
    {
        $errors = [];
        $groups = [];

        foreach ($items->groupBy(fn ($c) => $c->product->store_id) as $storeId => $storeItems) {
            $store = $storeItems->first()->product->store;
            $subtotal = 0;
            $weight = 0;
            $lines = [];

            foreach ($storeItems as $cart) {
                $p = $cart->product;
                $v = $cart->variant;
                $unitPrice = $cart->unitPrice();
                $availStock = $cart->availableStock();
                $variantLabel = $v?->label();

                if (! $p->is_active || $store->status !== 'approved') {
                    $errors[] = "Produk \"{$p->name}\" sudah tidak tersedia.";
                } elseif ($availStock < $cart->quantity) {
                    $suffix = $variantLabel ? " ({$variantLabel})" : '';
                    $errors[] = "Stok \"{$p->name}{$suffix}\" tidak mencukupi (tersisa {$availStock}).";
                }
                if ($store->user_id === $user->id) {
                    $errors[] = "Tidak dapat membeli produk dari toko sendiri ({$p->name}).";
                }
                $line = $unitPrice * $cart->quantity;
                $subtotal += $line;
                $weight += $p->weight_gram * $cart->quantity;
                $lines[] = [
                    'cart_id' => $cart->id,
                    'product_id' => $p->id,
                    'variant_id' => $v?->id,
                    'variant_label' => $variantLabel,
                    'name' => $p->name,
                    'image' => $cart->displayImage(),
                    'price' => $unitPrice,
                    'quantity' => $cart->quantity,
                    'weight_gram' => $p->weight_gram,
                    'line_total' => $line,
                ];
            }

            $distance = $address
                ? $this->shipping->distanceKm($store->latitude, $store->longitude, $address->latitude, $address->longitude)
                : 0;
            $serviceCode = $this->shipping->normalizeService($shippingServices[$store->id] ?? 'reguler');
            $cost = $address ? $this->shipping->cost($distance, $weight, $serviceCode) : 0;
            $shippingOptions = $address ? $this->shipping->options($distance, $weight) : [];

            $groups[] = [
                'store_id' => $store->id,
                'store_name' => $store->store_name,
                'store_city' => $store->city(),
                'items' => $lines,
                'subtotal' => $subtotal,
                'total_weight_gram' => $weight,
                'billable_kg' => $this->shipping->billableKg($weight),
                'distance_km' => $distance,
                'shipping_service' => $serviceCode,
                'shipping_options' => $shippingOptions,
                'shipping_cost' => $cost,
            ];
        }

        $totalProduct = array_sum(array_column($groups, 'subtotal'));
        $totalShipping = array_sum(array_column($groups, 'shipping_cost'));

        $discount = 0;
        $voucher = null;
        $voucherError = null;
        if ($voucherCode) {
            $voucher = Voucher::where('code', strtoupper(trim($voucherCode)))->first();
            if (! $voucher) {
                $voucherError = 'Kode voucher tidak ditemukan.';
            } elseif ($err = $voucher->validationError($totalProduct)) {
                $voucherError = $err;
                $voucher = null;
            } elseif ($this->voucherAlreadyUsedByUser($user, $voucher)) {
                $voucherError = 'Anda sudah pernah menggunakan voucher ini.';
                $voucher = null;
            } else {
                $discount = $voucher->calculateDiscount($totalProduct);
            }
        }

        return [
            'groups' => $groups,
            'total_product_price' => $totalProduct,
            'total_shipping_cost' => $totalShipping,
            'discount_amount' => $discount,
            'voucher' => $voucher ? ['code' => $voucher->code, 'label' => $voucher->label()] : null,
            'voucher_error' => $voucherError,
            'grand_total' => max(0, $totalProduct + $totalShipping - $discount),
            'errors' => array_values(array_unique($errors)),
            'has_address' => (bool) $address,
        ];
    }

    private function voucherAlreadyUsedByUser(User $user, Voucher $voucher): bool
    {
        return Transaction::where('user_id', $user->id)
            ->where('voucher_id', $voucher->id)
            ->whereIn('payment_status', ['pending', 'paid'])
            ->exists();
    }

    /**
     * Eksekusi checkout secara atomik:
     * kunci stok (lockForUpdate) -> buat 1 transaksi + N order per toko -> potong stok & kuota voucher -> hapus keranjang.
     *
     * @param  array<int|string, string|null>  $notes  Catatan pembeli per store_id
     * @param  array<int|string, string>  $shippingServices  Pilihan layanan pengiriman per store_id
     */
    public function checkout(User $user, array $cartIds, UserAddress $address, string $paymentMethod, ?string $voucherCode = null, array $notes = [], array $shippingServices = []): Transaction
    {
        if (! array_key_exists($paymentMethod, config('marketplace.payment_methods'))) {
            throw ValidationException::withMessages(['payment_method' => 'Metode pembayaran tidak valid.']);
        }
        if ($address->user_id !== $user->id) {
            throw ValidationException::withMessages(['address_id' => 'Alamat tidak valid.']);
        }

        $transaction = DB::transaction(function () use ($user, $cartIds, $address, $paymentMethod, $voucherCode, $notes, $shippingServices) {
            $carts = Cart::where('user_id', $user->id)->whereIn('id', $cartIds)->get();
            if ($carts->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Tidak ada item yang dipilih untuk checkout.']);
            }

            // Row-level locking produk & varian untuk mencegah overselling
            $products = Product::with('store')
                ->whereIn('id', $carts->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $variantIds = $carts->pluck('variant_id')->filter()->unique()->values();
            $variants = $variantIds->isNotEmpty()
                ? ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
                : collect();

            $groups = [];
            foreach ($carts as $cart) {
                $p = $products[$cart->product_id] ?? null;
                if (! $p || ! $p->is_active || $p->store->status !== 'approved') {
                    throw ValidationException::withMessages(['cart' => 'Ada produk yang sudah tidak tersedia. Periksa kembali keranjang Anda.']);
                }
                if ($p->store->user_id === $user->id) {
                    throw ValidationException::withMessages(['cart' => 'Tidak dapat membeli produk dari toko sendiri.']);
                }
                $v = $cart->variant_id ? ($variants[$cart->variant_id] ?? null) : null;
                if ($cart->variant_id && (! $v || $v->product_id !== $p->id)) {
                    throw ValidationException::withMessages(['cart' => "Varian produk \"{$p->name}\" sudah berubah. Periksa kembali keranjang Anda."]);
                }

                $availStock = $v ? (int) $v->stock : (int) $p->stock;
                if ($availStock < $cart->quantity) {
                    $suffix = $v ? ' ('.$v->label().')' : '';
                    throw ValidationException::withMessages(['cart' => "Stok \"{$p->name}{$suffix}\" tidak mencukupi (tersisa {$availStock})."]);
                }
                $groups[$p->store_id][] = [
                    'product' => $p,
                    'variant' => $v,
                    'unit_price' => $v ? (float) $v->price : (float) $p->price,
                    'qty' => $cart->quantity,
                ];
            }

            $orderRows = [];
            $totalProduct = 0;
            $totalShipping = 0;
            foreach ($groups as $storeId => $lines) {
                $store = $lines[0]['product']->store;
                $subtotal = collect($lines)->sum(fn ($l) => $l['unit_price'] * $l['qty']);
                $weight = collect($lines)->sum(fn ($l) => $l['product']->weight_gram * $l['qty']);
                $distance = $this->shipping->distanceKm($store->latitude, $store->longitude, $address->latitude, $address->longitude);
                $serviceCode = $this->shipping->normalizeService($shippingServices[$storeId] ?? 'reguler');
                $cost = $this->shipping->cost($distance, $weight, $serviceCode);
                $totalProduct += $subtotal;
                $totalShipping += $cost;
                $orderRows[] = compact('store', 'lines', 'subtotal', 'distance', 'cost', 'serviceCode');
            }

            // Voucher (dikunci juga agar kuota tidak terpakai melebihi batas)
            $voucher = null;
            $discount = 0;
            if ($voucherCode) {
                $voucher = Voucher::where('code', strtoupper(trim($voucherCode)))->lockForUpdate()->first();
                if (! $voucher) {
                    throw ValidationException::withMessages(['voucher_code' => 'Kode voucher tidak ditemukan.']);
                }
                if ($err = $voucher->validationError($totalProduct)) {
                    throw ValidationException::withMessages(['voucher_code' => $err]);
                }
                if ($this->voucherAlreadyUsedByUser($user, $voucher)) {
                    throw ValidationException::withMessages(['voucher_code' => 'Anda sudah pernah menggunakan voucher ini.']);
                }
                $discount = $voucher->calculateDiscount($totalProduct);
                $voucher->increment('used_count');
            }

            $transaction = Transaction::create([
                'invoice_number' => Transaction::generateInvoiceNumber(),
                'user_id' => $user->id,
                'voucher_id' => $voucher?->id,
                'voucher_code_snapshot' => $voucher?->code,
                'total_product_price' => $totalProduct,
                'total_shipping_cost' => $totalShipping,
                'discount_amount' => $discount,
                'grand_total' => max(0, $totalProduct + $totalShipping - $discount),
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
                'expires_at' => now()->addHours(config('marketplace.payment_expiry_hours')),
            ]);

            foreach ($orderRows as $row) {
                $note = isset($notes[$row['store']->id]) ? trim((string) $notes[$row['store']->id]) : null;
                $svcMeta = config('marketplace.shipping_services.'.$row['serviceCode'], ['label' => 'Reguler', 'etd' => '2–3 hari']);
                $snapshot = $address->snapshot();
                $snapshot['shipping_service'] = $row['serviceCode'];
                $snapshot['shipping_service_label'] = "{$svcMeta['label']} ({$svcMeta['etd']})";

                $order = Order::create([
                    'transaction_id' => $transaction->id,
                    'store_id' => $row['store']->id,
                    'address_snapshot' => $snapshot,
                    'shipping_cost' => $row['cost'],
                    'distance_km' => $row['distance'],
                    'subtotal' => $row['subtotal'],
                    'buyer_note' => $note !== '' ? mb_substr($note, 0, 500) : null,
                    'order_status' => 'unpaid',
                ]);

                foreach ($row['lines'] as $line) {
                    $p = $line['product'];
                    $v = $line['variant'];
                    $order->items()->create([
                        'product_id' => $p->id,
                        'variant_id' => $v?->id,
                        'product_name_snapshot' => $p->name,
                        'variant_snapshot' => $v?->label() ?: null,
                        'image_snapshot' => $v?->image_url ?: $p->image_url,
                        'price_snapshot' => $line['unit_price'],
                        'quantity' => $line['qty'],
                        'weight_snapshot' => $p->weight_gram,
                    ]);
                    if ($v) {
                        $v->decrement('stock', $line['qty']);
                    }
                    $p->decrement('stock', $line['qty']);
                }
            }

            Cart::whereIn('id', $carts->pluck('id'))->delete();

            return $transaction;
        });

        // Buat tagihan di payment gateway (di luar DB transaction agar lock cepat dilepas)
        $this->payment->createCharge($transaction);

        return $transaction->fresh(['orders.items', 'orders.store']);
    }
}
