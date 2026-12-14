<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BecomeSellerController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| A. Publik & Autentikasi
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products/{product}', [HomeController::class, 'show'])->name('products.show');
Route::get('/stores/{store}', [HomeController::class, 'store'])->name('stores.show');

// Proxy pencarian lokasi, wilayah Indonesia & fallback geolokasi peta (Leaflet.js)
Route::prefix('location')->name('location.')->group(function () {
    Route::get('/search', [LocationController::class, 'search'])->name('search');
    Route::get('/reverse', [LocationController::class, 'reverse'])->name('reverse');
    Route::get('/ip', [LocationController::class, 'ip'])->name('ip');
    Route::get('/provinces', [LocationController::class, 'provinces'])->name('provinces');
    Route::get('/regencies/{provinceId}', [LocationController::class, 'regencies'])->name('regencies');
    Route::get('/districts/{regencyId}', [LocationController::class, 'districts'])->name('districts');
    Route::get('/villages/{districtId}', [LocationController::class, 'villages'])->name('villages');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/verify-otp', [OtpController::class, 'show'])->name('otp.show');
    Route::post('/verify-otp', [OtpController::class, 'verify'])->name('otp.verify')->middleware('throttle:10,1');
    Route::post('/verify-otp/resend', [OtpController::class, 'resend'])->name('otp.resend')->middleware('throttle:5,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password', [ForgotPasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password/resend', [ForgotPasswordController::class, 'resend'])->name('password.resend')->middleware('throttle:5,1');
    Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:10,1');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::get('/auth/google/sandbox', [GoogleController::class, 'sandbox'])->name('google.sandbox');
    Route::post('/auth/google/sandbox', [GoogleController::class, 'sandboxLogin'])->name('google.sandbox.login');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Notifikasi in-app (semua user login)
Route::middleware(['auth', 'otp.verified'])->group(function () {
    Route::get('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

/*
|--------------------------------------------------------------------------
| B. Halaman Pelanggan (Buyer & Seller)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'otp.verified', 'role:buyer,seller'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::post('/addresses', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');

    Route::get('/cart', [CartController::class, 'index'])->name('cart');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/select-all', [CartController::class, 'selectAll'])->name('cart.select-all');
    Route::patch('/cart/{cart}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cart}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/preview', [CheckoutController::class, 'preview'])->name('checkout.preview');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/payment/{invoice}', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/payment/{invoice}/invoice-pdf', [PaymentController::class, 'invoicePdf'])->name('payment.invoice-pdf');
    Route::post('/payment/{invoice}/check', [PaymentController::class, 'checkStatus'])->name('payment.check');
    Route::post('/payment/{invoice}/simulate', [PaymentController::class, 'simulate'])->name('payment.simulate');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('/orders/{order}/items/{orderItem}/review', [ReviewController::class, 'store'])->name('orders.items.review');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/start/{store}', [ChatController::class, 'start'])->name('chat.start');
    Route::get('/chat/{conversation}/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'send'])->name('chat.send');

    Route::get('/become-seller', [BecomeSellerController::class, 'create'])->name('become-seller');
    Route::post('/become-seller', [BecomeSellerController::class, 'store'])->name('become-seller.store');
});

/*
|--------------------------------------------------------------------------
| C. Dashboard Penjual
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'otp.verified', 'role:seller', 'seller.approved'])
    ->prefix('seller')->name('seller.')->group(function () {
        Route::get('/dashboard', [Seller\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/products', [Seller\ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [Seller\ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [Seller\ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [Seller\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [Seller\ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/toggle', [Seller\ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/products/{product}/images/{image}', [Seller\ProductController::class, 'destroyImage'])->name('products.images.destroy');
        Route::delete('/products/{product}', [Seller\ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/orders', [Seller\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [Seller\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/ship', [Seller\OrderController::class, 'ship'])->name('orders.ship');
        Route::patch('/orders/{order}/tracking', [Seller\OrderController::class, 'updateTracking'])->name('orders.tracking');
        Route::post('/orders/{order}/cancel', [Seller\OrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/reports', [Seller\ReportController::class, 'index'])->name('reports');
        Route::get('/reports/export', [Seller\ReportController::class, 'export'])->name('reports.export');

        Route::get('/balance', [Seller\BalanceController::class, 'index'])->name('balance');
        Route::post('/balance/withdraw', [Seller\BalanceController::class, 'withdraw'])->name('balance.withdraw');

        Route::get('/settings', [Seller\SettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [Seller\SettingController::class, 'update'])->name('settings.update');
    });

/*
|--------------------------------------------------------------------------
| D. Panel Super Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'otp.verified', 'role:admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/sellers', [Admin\SellerController::class, 'index'])->name('sellers.index');
        Route::patch('/sellers/{store}/review', [Admin\SellerController::class, 'reviewAction'])->name('sellers.review');
        Route::patch('/sellers/{store}/suspend', [Admin\SellerController::class, 'suspend'])->name('sellers.suspend');

        Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/vouchers', [Admin\VoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [Admin\VoucherController::class, 'store'])->name('vouchers.store');
        Route::put('/vouchers/{voucher}', [Admin\VoucherController::class, 'update'])->name('vouchers.update');
        Route::patch('/vouchers/{voucher}/toggle', [Admin\VoucherController::class, 'toggle'])->name('vouchers.toggle');
        Route::delete('/vouchers/{voucher}', [Admin\VoucherController::class, 'destroy'])->name('vouchers.destroy');

        Route::get('/transactions', [Admin\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/transactions/export', [Admin\TransactionController::class, 'export'])->name('transactions.export');
        Route::get('/transactions/{transaction}', [Admin\TransactionController::class, 'show'])->name('transactions.show');

        Route::get('/withdrawals', [Admin\WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::patch('/withdrawals/{withdrawal}', [Admin\WithdrawalController::class, 'update'])->name('withdrawals.update');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');

        Route::get('/products', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::patch('/products/{product}/toggle', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
    });
