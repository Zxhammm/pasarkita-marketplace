<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Pengguna (Buyer, Seller, Super Admin)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50)->unique();
            $table->string('name', 100)->nullable()->comment('Nama lengkap (opsional)');
            $table->string('email', 120)->nullable()->unique();
            $table->string('phone', 20)->nullable()->unique();
            $table->string('password')->nullable()->comment('NULL jika murni login via Google OAuth');
            $table->string('google_id', 100)->nullable()->unique();
            $table->enum('role', ['buyer', 'seller', 'admin'])->default('buyer')->index('idx_users_role');
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
