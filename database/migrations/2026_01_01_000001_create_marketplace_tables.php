<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skema utama Marketplace Multi-Penjual (sesuai PRD bagian 7.2).
 * Menggunakan InnoDB untuk mendukung DB transaction & row-level locking.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 2. Verifikasi OTP
        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 10);
            $table->enum('type', ['email', 'phone', 'reset_pass']);
            $table->dateTime('expires_at');
            $table->boolean('is_used')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'code', 'type', 'is_used'], 'idx_otp_lookup');
        });

        // 3. Buku Alamat
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 50)->comment('Contoh: Rumah, Kantor, Kos');
            $table->string('recipient_name', 100);
            $table->string('phone', 20);
            $table->text('full_address');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_default'], 'idx_address_user');
        });

        // 4. Toko Penjual (1 user maksimal 1 toko)
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('store_name', 100)->unique();
            $table->text('description')->nullable();
            $table->text('address');
            $table->decimal('latitude', 10, 8)->comment('Titik asal hitung jarak ongkir');
            $table->decimal('longitude', 11, 8);
            $table->string('bank_name', 50);
            $table->string('bank_account', 50);
            $table->decimal('balance', 15, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending')->index('idx_stores_status');
            $table->timestamps();
        });

        // 5. Kategori Global
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        // 6. Produk
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight_gram')->default(100)->comment('Berat dalam gram untuk kalkulasi ongkir');
            $table->string('image_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'category_id'], 'idx_products_catalog');
            $table->index(['store_id', 'is_active'], 'idx_products_store');
            $table->fullText(['name', 'description'], 'ft_products_name');
        });

        // 7. Keranjang
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('is_selected')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'product_id'], 'uq_cart_user_product');
        });

        // 8. Voucher Platform
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->enum('discount_type', ['fixed', 'percent']);
            $table->decimal('discount_value', 15, 2);
            $table->decimal('max_discount', 15, 2)->nullable()->comment('Batas maksimal potongan untuk tipe persen');
            $table->decimal('min_purchase', 15, 2)->default(0);
            $table->unsignedInteger('quota')->default(0);
            $table->unsignedInteger('used_count')->default(0);
            $table->dateTime('valid_until');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['code', 'is_active', 'valid_until'], 'idx_vouchers_active');
        });

        // 9. Transaksi Induk (1x checkout)
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('voucher_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('total_product_price', 15, 2);
            $table->decimal('total_shipping_cost', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2);
            $table->string('payment_method', 50)->comment('Contoh: va_bca, qris, ewallet_gopay');
            $table->enum('payment_status', ['pending', 'paid', 'expired', 'failed', 'cancelled'])->default('pending');
            $table->string('payment_reference', 120)->nullable()->comment('ID/Token referensi dari Payment Gateway');
            $table->json('payment_details')->nullable()->comment('Nomor VA / URL QR / deeplink dari gateway');
            $table->dateTime('expires_at');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'payment_status'], 'idx_trx_user_status');
            $table->index(['payment_status', 'expires_at'], 'idx_trx_expired_job');
        });

        // 10. Sub-Pesanan per Toko
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->json('address_snapshot')->comment('Snapshot: recipient_name, phone, full_address');
            $table->decimal('shipping_cost', 15, 2);
            $table->decimal('distance_km', 10, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->comment('Total harga barang khusus toko ini');
            $table->string('tracking_number', 100)->nullable()->comment('Nomor resi diinput penjual saat status shipped');
            $table->string('courier', 50)->nullable();
            $table->enum('order_status', ['unpaid', 'processed', 'shipped', 'completed', 'cancelled'])->default('unpaid');
            $table->timestamps();
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->index(['store_id', 'order_status'], 'idx_orders_store_status');
            $table->index(['store_id', 'order_status', 'created_at'], 'idx_orders_report_date');
        });

        // 11. Item Pesanan (snapshot harga & berat)
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot', 150);
            $table->string('image_snapshot')->nullable();
            $table->decimal('price_snapshot', 15, 2);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('weight_snapshot')->comment('Berat satuan dalam gram saat dibeli');
        });

        // 12. Penarikan Saldo
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('bank_account', 100)->comment('Snapshot nama bank & nomor rekening saat pengajuan');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('admin_note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('processed_at')->nullable();
            $table->index(['store_id', 'status'], 'idx_withdraw_store');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('stores');
        Schema::dropIfExists('user_addresses');
        Schema::dropIfExists('otp_verifications');
    }
};
