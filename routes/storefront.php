<?php

use App\Http\Controllers\BuyerOrderActionController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestOrderController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrivacyRequestController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RefundRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::get('/produk', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])
    ->name('products.show');

Route::get('/privasi', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/syarat', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privasi/permintaan', [PrivacyRequestController::class, 'create'])->name('privacy.request');
Route::post('/privasi/permintaan', [PrivacyRequestController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('privacy.request.store');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::delete('/keranjang', [CartController::class, 'clear'])->name('cart.clear');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

Route::middleware(['auth', 'role:buyer'])->group(function (): void {
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/pesanan/{order:order_code}', [OrderController::class, 'show'])->name('orders.show');
});

Route::get('/pesanan/{order:order_code}/pembayaran', [PaymentController::class, 'show'])
    ->name('orders.payment');
Route::post('/pesanan/{order:order_code}/pembayaran', [PaymentController::class, 'create'])
    ->name('orders.payment.create');
Route::post('/pesanan/{order:order_code}/pembayaran/bukti', [PaymentController::class, 'proof'])
    ->name('orders.payment.proof');
Route::post('/pesanan/{order:order_code}/pembayaran/simulasi', [PaymentController::class, 'simulate'])
    ->name('orders.payment.simulate');

Route::post('/pesanan/{order:order_code}/batal', [BuyerOrderActionController::class, 'cancel'])
    ->middleware('throttle:10,1')
    ->name('orders.cancel');
Route::post('/pesanan/{order:order_code}/terima', [BuyerOrderActionController::class, 'confirm'])
    ->middleware('throttle:10,1')
    ->name('orders.confirm');
Route::get('/pesanan/{order:order_code}/refund', [RefundRequestController::class, 'create'])
    ->name('orders.refund.create');
Route::post('/pesanan/{order:order_code}/refund', [RefundRequestController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('orders.refund.store');

Route::get('/lacak-pesanan', [GuestOrderController::class, 'lookupForm'])
    ->name('guest.orders.lookup');
Route::post('/lacak-pesanan', [GuestOrderController::class, 'lookup'])
    ->middleware('throttle:10,1')
    ->name('guest.orders.lookup.store');
Route::get('/lacak-pesanan/{order:order_code}', [GuestOrderController::class, 'show'])
    ->name('guest.orders.show');
