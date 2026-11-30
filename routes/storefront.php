<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShippingRateController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::get('/produk', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])
    ->name('products.show');

Route::middleware(['auth', 'role:buyer'])->group(function (): void {
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::delete('/keranjang', [CartController::class, 'clear'])->name('cart.clear');

    Route::get('/checkout/ongkir', ShippingRateController::class)->name('checkout.shipping-rates');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');

    Route::get('/pesanan/{order:order_code}/pembayaran', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/pesanan/{order:order_code}/pembayaran/bukti', [PaymentController::class, 'uploadProof'])->name('payments.proof');
    Route::post('/pesanan/{order:order_code}/pembayaran/simulasi', [PaymentController::class, 'simulate'])->name('payments.simulate');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/pesanan/{order:order_code}', [OrderController::class, 'show'])->name('orders.show');
});
