<?php

use App\Http\Controllers\Api;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Marketplace Multi-Penjual (PRD Bagian 6)
|--------------------------------------------------------------------------
*/

// A. Autentikasi (Publik + Rate Limiting)
Route::prefix('auth')->group(function () {
    Route::post('/register', [Api\AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/google', [Api\AuthController::class, 'google'])->middleware('throttle:10,1');
    Route::post('/verify-otp', [Api\AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
    Route::post('/login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/forgot-password', [Api\AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [Api\AuthController::class, 'resetPassword'])->middleware('throttle:10,1');
});

// Katalog Publik
Route::get('/categories', [Api\CatalogController::class, 'categories']);
Route::get('/products', [Api\CatalogController::class, 'products']);
Route::get('/products/{product}', [Api\CatalogController::class, 'showProduct']);

// Webhook Midtrans (tanpa auth user, verifikasi SHA-512 signature key)
Route::post('/payments/webhook', [Api\PaymentController::class, 'webhook']);

// Terproteksi Sanctum
Route::middleware(['auth:sanctum', 'otp.verified'])->group(function () {
    Route::get('/user', fn (Request $request) => $request->user()->load('store'));
    Route::post('/auth/logout', [Api\AuthController::class, 'logout']);

    // Buku Alamat
    Route::get('/addresses', [Api\AddressController::class, 'index']);
    Route::post('/addresses', [Api\AddressController::class, 'store']);
    Route::put('/addresses/{address}', [Api\AddressController::class, 'update']);
    Route::delete('/addresses/{address}', [Api\AddressController::class, 'destroy']);

    // Payment methods, sinkronisasi status & simulasi
    Route::get('/payments/methods', [Api\PaymentController::class, 'methods']);
    Route::get('/payments/{invoice}/status', [Api\PaymentController::class, 'status'])->where('invoice', '.*');
    Route::post('/payments/simulate', [Api\PaymentController::class, 'simulate']);

    // B. Buyer & Seller (kecuali Admin)
    Route::middleware('role:buyer,seller')->group(function () {
        Route::get('/cart', [Api\CartController::class, 'index']);
        Route::post('/cart', [Api\CartController::class, 'store']);
        Route::patch('/cart/{cart}', [Api\CartController::class, 'update']);
        Route::delete('/cart/{cart}', [Api\CartController::class, 'destroy']);

        Route::post('/checkout/preview', [Api\CheckoutController::class, 'preview']);
        Route::post('/checkout', [Api\CheckoutController::class, 'store']);
        Route::get('/transactions/{invoice}', [Api\CheckoutController::class, 'showTransaction'])->where('invoice', '.*');

        Route::get('/orders', [Api\CheckoutController::class, 'orders']);
        Route::post('/orders/{order}/cancel', [Api\CheckoutController::class, 'cancelOrder']);
        Route::post('/orders/{order}/confirm', [Api\CheckoutController::class, 'confirmOrder']);
    });

    // Pengajuan buka toko (Buyer)
    Route::post('/stores/apply', [Api\CheckoutController::class, 'applyStore'])->middleware('role:buyer');

    // D. Modul Penjual
    Route::middleware(['role:seller', 'seller.approved'])->prefix('seller')->group(function () {
        Route::get('/products', [Api\SellerController::class, 'products']);
        Route::post('/products', [Api\SellerController::class, 'storeProduct']);
        Route::put('/products/{product}', [Api\SellerController::class, 'updateProduct']);
        Route::delete('/products/{product}', [Api\SellerController::class, 'destroyProduct']);

        Route::get('/orders', [Api\SellerController::class, 'orders']);
        Route::patch('/orders/{order}/ship', [Api\SellerController::class, 'shipOrder']);

        Route::get('/reports', [Api\SellerController::class, 'reports']);
        Route::get('/reports/export', [Api\SellerController::class, 'exportReport']);

        Route::get('/withdrawals', [Api\SellerController::class, 'withdrawals']);
        Route::post('/withdrawals', [Api\SellerController::class, 'requestWithdrawal']);
    });

    // E. Modul Super Admin
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/sellers', [Api\AdminController::class, 'sellers']);
        Route::patch('/sellers/{store}/review', [Api\AdminController::class, 'reviewSeller']);

        Route::post('/categories', [Api\AdminController::class, 'storeCategory']);
        Route::put('/categories/{category}', [Api\AdminController::class, 'updateCategory']);
        Route::delete('/categories/{category}', [Api\AdminController::class, 'destroyCategory']);

        Route::get('/vouchers', [Api\AdminController::class, 'vouchers']);
        Route::post('/vouchers', [Api\AdminController::class, 'storeVoucher']);
        Route::put('/vouchers/{voucher}', [Api\AdminController::class, 'updateVoucher']);
        Route::delete('/vouchers/{voucher}', [Api\AdminController::class, 'destroyVoucher']);

        Route::get('/transactions', [Api\AdminController::class, 'transactions']);
        Route::patch('/withdrawals/{withdrawal}', [Api\AdminController::class, 'updateWithdrawal']);
    });
});
