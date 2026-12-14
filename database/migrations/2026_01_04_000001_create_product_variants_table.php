<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan dukungan varian produk (warna & ukuran) beserta stok & harga per varian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('color', 60)->nullable();
            $table->string('size', 40)->nullable();
            $table->decimal('price', 15, 2);
            $table->unsignedInteger('stock')->default(0);
            $table->string('image_url')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'color', 'size'], 'idx_variants_product_attr');
        });

        Schema::table('carts', function (Blueprint $table) {
            // Tambah indeks user_id dulu agar MySQL tidak menolak drop unique constraint uq_cart_user_product
            $table->index('user_id', 'idx_carts_user');
            $table->dropUnique('uq_cart_user_product');
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->cascadeOnDelete();
            $table->index(['user_id', 'product_id', 'variant_id'], 'idx_carts_user_prod_var');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->after('product_id')->constrained('product_variants')->nullOnDelete();
            $table->string('variant_snapshot', 120)->nullable()->after('product_name_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variant_id');
            $table->dropColumn('variant_snapshot');
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->dropIndex('idx_carts_user_prod_var');
            $table->dropConstrainedForeignId('variant_id');
            $table->unique(['user_id', 'product_id'], 'uq_cart_user_product');
            $table->dropIndex('idx_carts_user');
        });

        Schema::dropIfExists('product_variants');
    }
};
