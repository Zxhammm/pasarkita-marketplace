<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ShippingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_haversine_shipping_and_weight_rounding(): void
    {
        $shipping = app(ShippingService::class);
        $this->assertSame(1, $shipping->billableKg(500));
        $this->assertSame(1, $shipping->billableKg(1000));
        $this->assertSame(2, $shipping->billableKg(1200));

        // Jakarta (-6.16, 106.817) to Depok (-6.3683, 106.832) ~ 23.2 km
        $km = $shipping->distanceKm(-6.16, 106.817, -6.3683, 106.832);
        $this->assertGreaterThan(20, $km);
        $this->assertLessThan(26, $km);

        $cost1kg = $shipping->cost($km, 800);
        $cost2kg = $shipping->cost($km, 1200);
        $this->assertGreaterThan($cost1kg, $cost2kg);
    }

    public function test_public_and_role_pages_render_without_errors(): void
    {
        $product = Product::first();
        $store = Store::where('status', 'approved')->first();

        // Guest pages
        $this->get('/')->assertOk()->assertSee('Pasar');
        $this->get("/products/{$product->id}")->assertOk()->assertSee($product->name);
        $this->get("/stores/{$store->id}")->assertOk()->assertSee($store->store_name);
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();

        // Buyer pages
        $buyer = User::where('username', 'budi')->first();
        $order = Order::whereHas('transaction', fn ($q) => $q->where('user_id', $buyer->id))->first();
        $this->actingAs($buyer)->get('/profile')->assertOk();
        $this->actingAs($buyer)->get('/cart')->assertOk();
        $this->actingAs($buyer)->get('/orders')->assertOk();
        $this->actingAs($buyer)->get("/orders/{$order->id}")->assertOk();
        $this->actingAs($buyer)->get('/payment/'.$order->transaction->invoiceSlug())->assertOk();
        $this->actingAs($buyer)->get('/become-seller')->assertOk();
        // Buyer blocked from seller & admin
        $this->actingAs($buyer)->get('/seller/dashboard')->assertForbidden();
        $this->actingAs($buyer)->get('/admin/dashboard')->assertForbidden();

        // Seller pages
        $seller = User::where('username', 'tokojaya')->first();
        $sellerOrder = Order::where('store_id', $seller->store->id)->first();
        $this->actingAs($seller)->get('/seller/dashboard')->assertOk();
        $this->actingAs($seller)->get('/seller/products')->assertOk();
        $this->actingAs($seller)->get('/seller/products/create')->assertOk();
        $this->actingAs($seller)->get('/seller/orders')->assertOk();
        $this->actingAs($seller)->get("/seller/orders/{$sellerOrder->id}")->assertOk();
        $this->actingAs($seller)->get('/seller/reports')->assertOk();
        $this->actingAs($seller)->get('/seller/reports/export?format=xlsx')->assertOk();
        $this->actingAs($seller)->get('/seller/reports/export?format=pdf')->assertOk();
        $this->actingAs($seller)->get('/seller/balance')->assertOk();
        // Seller can still shop
        $this->actingAs($seller)->get('/cart')->assertOk();
        // Seller blocked from admin
        $this->actingAs($seller)->get('/admin/dashboard')->assertForbidden();

        // Admin pages
        $admin = User::where('username', 'admin')->first();
        $trx = Transaction::first();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/sellers')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
        $this->actingAs($admin)->get('/admin/vouchers')->assertOk();
        $this->actingAs($admin)->get('/admin/transactions')->assertOk();
        $this->actingAs($admin)->get("/admin/transactions/{$trx->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/withdrawals')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        // Admin redirected away from buyer cart
        $this->actingAs($admin)->get('/cart')->assertRedirect(route('admin.dashboard'));
    }

    public function test_registration_otp_and_flexible_login_via_api(): void
    {
        $res = $this->postJson('/api/auth/register', [
            'username' => 'rina_test',
            'phone' => '081988887777',
            'password' => 'secret123',
        ])->assertCreated();

        $code = $res->json('otp_debug_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        // Cannot login before OTP
        $this->postJson('/api/auth/login', [
            'identifier' => '081988887777',
            'password' => 'secret123',
        ])->assertForbidden();

        // Verify OTP
        $verify = $this->postJson('/api/auth/verify-otp', [
            'identifier' => 'rina_test',
            'code' => $code,
            'type' => 'phone',
        ])->assertOk();
        $this->assertNotEmpty($verify->json('token'));

        // Login with phone or username
        $this->postJson('/api/auth/login', ['identifier' => '081988887777', 'password' => 'secret123'])->assertOk();
        $this->postJson('/api/auth/login', ['identifier' => 'rina_test', 'password' => 'secret123'])->assertOk();
    }

    public function test_self_purchase_protection(): void
    {
        $seller = User::where('username', 'tokojaya')->first();
        $ownProduct = $seller->store->products()->first();

        $this->actingAs($seller)
            ->post('/cart', ['product_id' => $ownProduct->id, 'quantity' => 1])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseMissing('carts', ['user_id' => $seller->id, 'product_id' => $ownProduct->id]);
    }

    public function test_multi_vendor_checkout_order_splitting_escrow_and_withdrawal(): void
    {
        $buyer = User::where('username', 'budi')->first();
        $address = $buyer->defaultAddress;

        $store1 = Store::where('store_name', 'Toko Elektronik Jaya')->first();
        $store2 = Store::where('store_name', 'Rumah Batik & Kopi Nusantara')->first();
        $p1 = $store1->products()->first();
        $p2 = $store2->products()->first();
        $initialStock1 = $p1->stock;
        $initialStock2 = $p2->stock;
        $initialBalance1 = (float) $store1->balance;

        // Add items from 2 different stores
        $this->actingAs($buyer)->post('/cart', ['product_id' => $p1->id, 'quantity' => 2])->assertRedirect();
        $this->actingAs($buyer)->post('/cart', ['product_id' => $p2->id, 'quantity' => 1])->assertRedirect();

        // Checkout with voucher HEMAT20K
        $res = $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'va_bca',
            'voucher_code' => 'HEMAT20K',
        ]);
        $res->assertRedirect();

        $trx = Transaction::latest('id')->first();
        $this->assertSame('pending', $trx->payment_status);
        $this->assertEquals(20000, (float) $trx->discount_amount);
        // Order splitting: 1 transaction -> 2 orders
        $this->assertCount(2, $trx->orders);

        // Stock decremented immediately
        $this->assertSame($initialStock1 - 2, $p1->fresh()->stock);
        $this->assertSame($initialStock2 - 1, $p2->fresh()->stock);
        // Voucher quota used
        $this->assertSame(1, Voucher::where('code', 'HEMAT20K')->first()->used_count);

        // Simulate payment paid
        $this->actingAs($buyer)->post('/payment/'.$trx->invoiceSlug().'/simulate', ['action' => 'paid'])->assertRedirect();
        $this->assertSame('paid', $trx->fresh()->payment_status);
        $this->assertTrue($trx->orders()->get()->every(fn ($o) => $o->order_status === 'processed'));

        // Seller 1 ships order (requires tracking number)
        $order1 = $trx->orders()->where('store_id', $store1->id)->first();
        $seller1 = $store1->user;
        $this->actingAs($seller1)->patch("/seller/orders/{$order1->id}/ship", [
            'courier' => 'JNE',
            'tracking_number' => 'JNE9988776655',
        ])->assertRedirect();
        $this->assertSame('shipped', $order1->fresh()->order_status);

        // Buyer confirms received -> completed & escrow credited to store1.balance
        $this->actingAs($buyer)->post("/orders/{$order1->id}/confirm")->assertRedirect();
        $this->assertSame('completed', $order1->fresh()->order_status);
        $this->assertEquals($initialBalance1 + (float) $order1->subtotal, (float) $store1->fresh()->balance);

        // Seller requests withdrawal, Admin rejects -> balance refunded
        $beforeWd = (float) $store1->fresh()->balance;
        $this->actingAs($seller1)->post('/seller/balance/withdraw', ['amount' => 50000])->assertRedirect();
        $this->assertEquals($beforeWd - 50000, (float) $store1->fresh()->balance);

        $wd = $store1->withdrawals()->latest('id')->first();
        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin)->patch("/admin/withdrawals/{$wd->id}", ['status' => 'rejected', 'admin_note' => 'Rekening salah'])->assertRedirect();
        $this->assertEquals($beforeWd, (float) $store1->fresh()->balance);
    }

    public function test_stock_rollback_when_transaction_expires_via_scheduler(): void
    {
        $buyer = User::where('username', 'budi')->first();
        $address = $buyer->defaultAddress;
        $product = Product::first();
        $initialStock = $product->stock;

        $this->actingAs($buyer)->post('/cart', ['product_id' => $product->id, 'quantity' => 3]);
        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'qris',
            'voucher_code' => 'DISKON10',
        ]);

        $this->assertSame($initialStock - 3, $product->fresh()->stock);
        $this->assertSame(1, Voucher::where('code', 'DISKON10')->first()->used_count);

        // Force expiry in DB and run scheduled command
        $trx = Transaction::latest('id')->first();
        $trx->update(['expires_at' => now()->subMinute()]);

        Artisan::call('transactions:expire');

        $this->assertSame('expired', $trx->fresh()->payment_status);
        $this->assertSame('cancelled', $trx->orders()->first()->order_status);
        $this->assertSame($initialStock, $product->fresh()->stock);
        $this->assertSame(0, Voucher::where('code', 'DISKON10')->first()->used_count);
    }

    public function test_admin_approves_pending_seller_and_upgrades_role(): void
    {
        $applicant = User::where('username', 'siti')->first();
        $store = $applicant->store;
        $this->assertSame('buyer', $applicant->role);
        $this->assertSame('pending', $store->status);

        $admin = User::where('username', 'admin')->first();
        $this->actingAs($admin)->patch("/admin/sellers/{$store->id}/review", ['status' => 'approved'])->assertRedirect();

        $this->assertSame('approved', $store->fresh()->status);
        $this->assertSame('seller', $applicant->fresh()->role);
        $this->actingAs($applicant->fresh())->get('/seller/dashboard')->assertOk();
    }

    public function test_rest_api_full_flow_privacy_and_webhook_signature(): void
    {
        // Public catalog
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(5, 'data');
        $this->getJson('/api/products?search=Earphone')->assertOk();

        // Buyer login via API
        $token = $this->postJson('/api/auth/login', [
            'identifier' => 'budi',
            'password' => 'password',
        ])->assertOk()->json('token');

        $buyer = User::where('username', 'budi')->first();
        $product = Product::first();
        $originalPrice = (float) $product->price;

        // Add to cart & grouped cart response
        $cartId = $this->withToken($token)->postJson('/api/cart', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertCreated()->json('data.id');

        $this->withToken($token)->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('data.0.store_id', $product->store_id);

        // Preview & Checkout
        $this->withToken($token)->postJson('/api/checkout/preview', [
            'address_id' => $buyer->defaultAddress->id,
        ])->assertOk()->assertJsonPath('has_address', true);

        $trxData = $this->withToken($token)->postJson('/api/checkout', [
            'address_id' => $buyer->defaultAddress->id,
            'payment_method' => 'qris',
            'cart_item_ids' => [$cartId],
        ])->assertCreated()->json('data');

        // Price snapshot immutability: change product price after checkout
        $product->update(['price' => 999999]);
        $trx = Transaction::where('invoice_number', $trxData['invoice_number'])->first();
        $this->assertEquals($originalPrice, (float) $trx->orders->first()->items->first()->price_snapshot);

        // Webhook rejects invalid signature
        $this->postJson('/api/payments/webhook', [
            'order_id' => $trx->invoiceSlug(),
            'status_code' => '200',
            'gross_amount' => (string) (int) $trx->grand_total,
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // Simulate paid via API
        $this->withToken($token)->postJson('/api/payments/simulate', [
            'invoice_number' => $trx->invoice_number,
            'action' => 'paid',
        ])->assertOk()->assertJsonPath('data.payment_status', 'paid');

        // Seller API orders: verify buyer info is restricted (no email/username)
        $sellerToken = $this->postJson('/api/auth/login', [
            'identifier' => $product->store->user->username,
            'password' => 'password',
        ])->assertOk()->json('token');

        app('auth')->forgetGuards();
        $sellerOrderRes = $this->withToken($sellerToken)->getJson('/api/seller/orders')->assertOk();
        $firstOrder = $sellerOrderRes->json('data.0');
        $this->assertArrayHasKey('recipient_name', $firstOrder);
        $this->assertArrayHasKey('shipping_address', $firstOrder);
        $this->assertArrayHasKey('phone', $firstOrder);
        $this->assertArrayHasKey('tracking_number', $firstOrder);
        $this->assertArrayNotHasKey('email', $firstOrder);
        $this->assertArrayNotHasKey('username', $firstOrder);
    }

    public function test_google_oauth_sandbox_bypasses_otp_and_location_endpoints_work(): void
    {
        // Google redirect falls back to sandbox chooser in local/test env when creds are empty
        $this->get('/auth/google')->assertRedirect(route('google.sandbox'));
        $this->get('/auth/google/sandbox')->assertOk()->assertSee('Pilih akun Google');

        // Login with new Google account bypasses OTP (is_verified = true)
        $this->post('/auth/google/sandbox', [
            'name' => 'Rina Kartika',
            'email' => 'rina.kartika@gmail.com',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $user = User::where('email', 'rina.kartika@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_verified);
        $this->assertNotNull($user->google_id);

        // Location search & IP geolocation fallback endpoints
        $search = $this->getJson('/location/search?q=Bandung')->assertOk()->assertJsonStructure([['display_name', 'lat', 'lon']]);
        $this->assertNotEmpty($search->json());
        $this->getJson('/location/ip')->assertOk()->assertJsonStructure(['ok', 'lat', 'lon', 'label', 'source']);
    }

    public function test_phase_2_3_4_hardening_seller_tools_reviews_wishlist_and_chat(): void
    {
        // 1. OTP hashing + max attempts + API verify-otp blocks reset_pass
        $reg = $this->postJson('/api/auth/register', [
            'username' => 'otp_guard_user',
            'phone' => '081977776666',
            'password' => 'secret123',
        ])->assertCreated();
        $realCode = $reg->json('otp_debug_code');
        $otpRow = \App\Models\OtpVerification::latest('id')->first();
        $this->assertNotSame($realCode, $otpRow->code); // Tersimpan sebagai hash, bukan plain text

        // reset_pass ditolak di verify-otp
        $this->postJson('/api/auth/verify-otp', [
            'identifier' => 'otp_guard_user',
            'code' => $realCode,
            'type' => 'reset_pass',
        ])->assertUnprocessable();

        // 5x salah input otomatis membatalkan OTP
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/verify-otp', [
                'identifier' => 'otp_guard_user',
                'code' => $realCode === '000000' ? '111111' : '000000',
                'type' => 'phone',
            ])->assertUnprocessable();
        }
        $this->assertTrue($otpRow->fresh()->is_used);
        // Bahkan kode benar sekarang ditolak karena sudah terkunci
        $this->postJson('/api/auth/verify-otp', [
            'identifier' => 'otp_guard_user',
            'code' => $realCode,
            'type' => 'phone',
        ])->assertUnprocessable();

        // 2. Beli Langsung (buy_now) langsung ke checkout & voucher 1x per user + buyer_note + voucher_code_snapshot
        $buyer = User::where('username', 'budi')->first();
        $p1 = Product::where('name', 'like', '%Earphone%')->first();
        $p2 = Product::where('name', 'like', '%Kopi%')->first();
        $this->actingAs($buyer)->post('/cart', ['product_id' => $p2->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/cart', ['product_id' => $p1->id, 'quantity' => 1, 'buy_now' => 1])
            ->assertRedirect(route('checkout'));

        $this->assertFalse(Cart::where('user_id', $buyer->id)->where('product_id', $p2->id)->first()->is_selected);
        $this->assertTrue(Cart::where('user_id', $buyer->id)->where('product_id', $p1->id)->first()->is_selected);

        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $buyer->defaultAddress->id,
            'payment_method' => 'qris',
            'voucher_code' => 'HEMAT20K',
            'notes' => [$p1->store_id => 'Tolong bubble wrap tebal'],
        ])->assertRedirect();

        $trx = Transaction::latest('id')->first();
        $this->assertSame('HEMAT20K', $trx->voucher_code_snapshot);
        $this->assertSame('Tolong bubble wrap tebal', $trx->orders->first()->buyer_note);

        // Voucher sama tidak bisa dipakai lagi oleh user yang sama
        $this->actingAs($buyer)->post('/cart', ['product_id' => $p1->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $buyer->defaultAddress->id,
            'payment_method' => 'qris',
            'voucher_code' => 'HEMAT20K',
        ])->assertSessionHasErrors('voucher_code');

        // 3. Seller settings, edit resi, cancel oleh penjual, & true XLSX binary export
        $seller = $p1->store->user;
        $this->actingAs($seller)->get('/seller/settings')->assertOk();
        $this->actingAs($seller)->put('/seller/settings', [
            'store_name' => $p1->store->store_name,
            'description' => 'Deskripsi toko diperbarui.',
            'address' => $p1->store->address,
            'latitude' => $p1->store->latitude,
            'longitude' => $p1->store->longitude,
            'bank_name' => 'BCA',
            'bank_account' => $p1->store->bank_account,
        ])->assertRedirect();

        // Bayar transaksi lalu tes edit tracking
        $this->actingAs($buyer)->post('/payment/'.$trx->invoiceSlug().'/simulate', ['action' => 'paid'])->assertRedirect();
        $order = $trx->orders()->first();
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/ship", ['courier' => 'JNE', 'tracking_number' => 'JNE11111111'])->assertRedirect();
        $this->actingAs($seller)->patch("/seller/orders/{$order->id}/tracking", ['courier' => 'SiCepat', 'tracking_number' => 'SICEPAT9999'])->assertRedirect();
        $this->assertSame('SICEPAT9999', $order->fresh()->tracking_number);

        // Notifikasi diterima pembeli
        $this->assertGreaterThan(0, $buyer->notifications()->count());

        // Export .xlsx asli (signature ZIP "PK") pada Seller & Admin
        $sellerXlsx = $this->actingAs($seller)->get('/seller/reports/export?format=xlsx')->assertOk();
        $this->assertStringStartsWith('PK', $sellerXlsx->getContent());

        $admin = User::where('username', 'admin')->first();
        $adminXlsx = $this->actingAs($admin)->get('/admin/transactions/export?format=xlsx')->assertOk();
        $this->assertStringStartsWith('PK', $adminXlsx->getContent());
        $this->actingAs($admin)->get('/admin/transactions/export?format=pdf')->assertOk();

        // 4. Review setelah completed, Wishlist, Chat, & Filter Lanjutan
        $this->actingAs($buyer)->post("/orders/{$order->id}/confirm")->assertRedirect();
        $item = $order->items()->first();
        $this->actingAs($buyer)->post("/orders/{$order->id}/items/{$item->id}/review", [
            'rating' => 5,
            'comment' => 'Produk sangat memuaskan!',
        ])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['order_item_id' => $item->id, 'rating' => 5]);

        // Wishlist toggle
        $this->actingAs($buyer)->postJson("/wishlist/toggle/{$p1->id}")->assertOk()->assertJson(['wishlisted' => true]);
        $this->actingAs($buyer)->get('/wishlist')->assertOk()->assertSee($p1->name);

        // Chat pembeli <-> penjual
        $this->actingAs($buyer)->post("/chat/start/{$p2->store_id}", ['product_id' => $p2->id])->assertRedirect();
        $conv = \App\Models\Conversation::where('buyer_id', $buyer->id)->where('store_id', $p2->store_id)->first();
        $this->actingAs($buyer)->postJson("/chat/{$conv->id}/messages", ['body' => 'Halo kak, stok ready?'])
            ->assertCreated()->assertJsonPath('message.body', 'Halo kak, stok ready?');
        $this->actingAs($buyer)->get('/chat?c='.$conv->id)->assertOk();

        // Filter katalog lanjutan (harga min/max, kota, stok, deskripsi)
        $this->get('/?min_price=50000&max_price=300000&city=Bandung&in_stock=1&sort=rating')->assertOk();
        $this->get('/?search=primisima')->assertOk()->assertSee('Kemeja Batik');
    }

    public function test_structured_address_regions_phone_normalization_and_product_shipping_estimate(): void
    {
        $buyer = User::where('username', 'budi')->first();
        $product = Product::visible()->first();

        // 1. Endpoint daftar provinsi Indonesia bekerja (live atau fallback)
        $provinces = $this->getJson('/location/provinces')->assertOk()->assertJsonStructure([['id', 'name']]);
        $this->assertNotEmpty($provinces->json());

        // 2. Tambah alamat dengan format HP bertanda strip & wilayah terstruktur + patokan
        $this->actingAs($buyer)->post('/addresses', [
            'label' => 'Kantor Baru',
            'recipient_name' => 'Budi Santoso',
            'phone' => '+62 812-9988-7766',
            'province_name' => 'Jawa Barat',
            'city_name' => 'Kota Bandung',
            'district_name' => 'Coblong',
            'village_name' => 'Dago',
            'postal_code' => '40135',
            'landmark' => 'Seberang taman kota',
            'full_address' => 'Jl. Ir. H. Juanda No. 88',
            'latitude' => -6.885123,
            'longitude' => 107.613456,
            'is_default' => 1,
        ])->assertRedirect(route('profile', ['tab' => 'addresses']));

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $buyer->id,
            'label' => 'Kantor Baru',
            'phone' => '081299887766',
            'city_name' => 'Kota Bandung',
            'district_name' => 'Coblong',
            'postal_code' => '40135',
            'landmark' => 'Seberang taman kota',
            'is_default' => true,
        ]);

        // 3. Halaman detail produk menampilkan estimasi ongkir ke alamat utama pembeli + lightbox foto
        $this->actingAs($buyer)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Estimasi ongkir')
            ->assertSee('Coblong, Kota Bandung')
            ->assertSee('openLightbox()');

        // 4. Pilihan layanan pengiriman (Hemat < Reguler < Express) & unduh Invoice PDF pembeli
        $shipping = app(\App\Services\ShippingService::class);
        $hemat = $shipping->cost(30.0, 1000, 'hemat');
        $reguler = $shipping->cost(30.0, 1000, 'reguler');
        $express = $shipping->cost(30.0, 1000, 'express');
        $this->assertLessThan($reguler, $hemat);
        $this->assertLessThan($express, $reguler);

        $paidTrx = Transaction::where('user_id', $buyer->id)->where('payment_status', 'paid')->first();
        $this->assertNotNull($paidTrx);
        $this->actingAs($buyer)
            ->get(route('payment.invoice-pdf', $paidTrx->invoiceSlug()))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_product_variants_color_size_cart_checkout_and_rollback(): void
    {
        $seller = User::where('username', 'tokojaya')->first();
        $buyer = User::where('username', 'budi')->first();
        $catId = \App\Models\Category::first()->id;

        // 1. Penjual membuat produk baru dengan varian warna & ukuran
        $this->actingAs($seller)->post('/seller/products', [
            'category_id' => $catId,
            'name' => 'Kaos Polos Premium',
            'price' => 75000,
            'stock' => 1,
            'weight_gram' => 200,
            'is_active' => 1,
            'variants' => [
                ['color' => 'Hitam', 'size' => 'M', 'price' => 75000, 'stock' => 5],
                ['color' => 'Putih', 'size' => 'XL', 'price' => 85000, 'stock' => 3],
            ],
        ])->assertRedirect(route('seller.products.index'));

        $product = Product::with('variants')->where('name', 'Kaos Polos Premium')->firstOrFail();
        $this->assertCount(2, $product->variants);
        $this->assertSame(8, $product->stock); // 5 + 3 tersinkron otomatis

        $vHitamM = $product->variants->firstWhere('color', 'Hitam');
        $vPutihXL = $product->variants->firstWhere('color', 'Putih');

        // 2. Halaman produk menampilkan pemilih warna & ukuran
        $this->actingAs($buyer)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Pilih Warna')
            ->assertSee('Pilih Ukuran');

        // 3. Pembeli bisa menambahkan 2 varian berbeda dari produk yang sama ke keranjang
        $this->actingAs($buyer)->post('/cart', ['product_id' => $product->id, 'variant_id' => $vHitamM->id, 'quantity' => 2])->assertRedirect();
        $this->actingAs($buyer)->post('/cart', ['product_id' => $product->id, 'variant_id' => $vPutihXL->id, 'quantity' => 1])->assertRedirect();
        $this->assertSame(2, Cart::where('user_id', $buyer->id)->where('product_id', $product->id)->count());

        // 4. Checkout mencatat harga & snapshot masing-masing varian + mengurangi stok varian
        $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $buyer->defaultAddress->id,
            'payment_method' => 'va_bca',
        ])->assertRedirect();

        $this->assertSame(3, $vHitamM->fresh()->stock);
        $this->assertSame(2, $vPutihXL->fresh()->stock);
        $this->assertSame(5, $product->fresh()->stock);

        $trx = Transaction::latest('id')->first();
        $this->assertDatabaseHas('order_items', [
            'variant_id' => $vPutihXL->id,
            'variant_snapshot' => 'Warna: Putih · Ukuran: XL',
            'price_snapshot' => 85000,
        ]);

        // 5. Pembatalan transaksi mengembalikan stok tiap varian & stok produk
        $order = $trx->orders()->first();
        $this->actingAs($buyer)->post("/orders/{$order->id}/cancel")->assertRedirect();
        $this->assertSame(5, $vHitamM->fresh()->stock);
        $this->assertSame(3, $vPutihXL->fresh()->stock);
        $this->assertSame(8, $product->fresh()->stock);
    }
}
