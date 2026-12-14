<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hardening OTP (hash kode + batas percobaan)
        Schema::table('otp_verifications', function (Blueprint $table) {
            $table->string('code', 255)->change();
            $table->unsignedTinyInteger('attempts')->default(0)->after('is_used');
        });

        // 2. Pengaturan toko (logo & alasan penolakan verifikasi)
        Schema::table('stores', function (Blueprint $table) {
            $table->string('logo_url')->nullable()->after('description');
            $table->string('rejection_reason', 500)->nullable()->after('status');
        });

        // 3. Snapshot kode voucher pada transaksi
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('voucher_code_snapshot', 30)->nullable()->after('voucher_id');
        });

        // 4. Catatan pembeli & alasan pembatalan pesanan
        Schema::table('orders', function (Blueprint $table) {
            $table->string('buyer_note', 500)->nullable()->after('subtotal');
            $table->string('cancel_reason', 500)->nullable()->after('order_status');
        });

        // 5. Galeri multi-foto produk
        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('image_url');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['product_id', 'sort_order']);
        });

        // 6. Notifikasi in-app (Laravel Database Notifications)
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // 7. Rating & ulasan produk (khusus pesanan completed)
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });

        // 8. Wishlist / favorit pembeli
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['user_id', 'product_id'], 'uq_wishlist_user_product');
        });

        // 9. Chat pembeli <-> penjual
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['buyer_id', 'store_id'], 'uq_conv_buyer_store');
            $table->index('last_message_at');
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('wishlists');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('product_images');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['buyer_note', 'cancel_reason']);
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('voucher_code_snapshot');
        });
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['logo_url', 'rejection_reason']);
        });
        Schema::table('otp_verifications', function (Blueprint $table) {
            $table->dropColumn('attempts');
            $table->string('code', 10)->change();
        });
    }
};
