<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PrivacyRequestController as AdminPrivacyRequestController;
use App\Http\Controllers\Admin\ProductColorController;
use App\Http\Controllers\Admin\ProductColorImageController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\ShipmentLabelController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,admin_master', 'audit.admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('products', ProductController::class)->except(['show', 'destroy']);
        Route::patch('products/{product}/deactivate', [ProductController::class, 'deactivate'])->name('products.deactivate');

        Route::post('products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
        Route::delete('product-images/{image}', [ProductImageController::class, 'destroy'])->name('product-images.destroy');

        Route::post('products/{product}/colors', [ProductColorController::class, 'store'])->name('products.colors.store');
        Route::delete('colors/{color}', [ProductColorController::class, 'destroy'])->name('colors.destroy');

        Route::post('colors/{color}/images', [ProductColorImageController::class, 'store'])->name('colors.images.store');
        Route::delete('images/{image}', [ProductColorImageController::class, 'destroy'])->name('images.destroy');

        Route::post('colors/{color}/variants', [ProductVariantController::class, 'store'])->name('colors.variants.store');
        Route::put('colors/{color}/variants', [ProductVariantController::class, 'updateMany'])->name('colors.variants.update');
        Route::delete('variants/{variant}', [ProductVariantController::class, 'destroy'])->name('variants.destroy');

        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('orders/bulk-status', [AdminOrderController::class, 'bulkStatus'])->name('orders.bulk-status');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/refund', [AdminOrderController::class, 'refund'])->name('orders.refund');
        Route::get('orders/{order}/refund/{refund}/evidence', [AdminOrderController::class, 'refundEvidence'])->name('orders.refund.evidence');
        Route::post('orders/{order}/refund/{refund}/approve', [AdminOrderController::class, 'approveRefund'])->name('orders.refund.approve');
        Route::post('orders/{order}/refund/{refund}/reject', [AdminOrderController::class, 'rejectRefund'])->name('orders.refund.reject');

        Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
        Route::get('payments/{payment}/proof', [AdminPaymentController::class, 'proof'])->name('payments.proof');
        Route::post('payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');

        Route::get('shipments/{shipment}/label', [ShipmentLabelController::class, 'show'])->name('shipments.label');
        Route::post('orders/{order}/shipment', [ShipmentController::class, 'store'])->name('orders.shipment.store');
        Route::patch('shipments/{shipment}/tracking', [ShipmentController::class, 'tracking'])->name('shipments.tracking');
        Route::post('shipments/{shipment}/lost', [ShipmentController::class, 'lost'])->name('shipments.lost');
        Route::post('shipments/{shipment}/returned', [ShipmentController::class, 'returned'])->name('shipments.returned');

        Route::middleware('role:admin_master')->group(function (): void {
            Route::get('/admins', [UserController::class, 'index'])->name('admins.index');
            Route::get('/admins/create', [UserController::class, 'create'])->name('admins.create');
            Route::post('/admins', [UserController::class, 'store'])->name('admins.store');
            Route::patch('/admins/{user}/deactivate', [UserController::class, 'deactivate'])->name('admins.deactivate');
            Route::patch('/admins/{user}/activate', [UserController::class, 'activate'])->name('admins.activate');

            Route::get('/permintaan-privasi', [AdminPrivacyRequestController::class, 'index'])->name('privacy-requests.index');
            Route::post('/permintaan-privasi/{privacyRequest}', [AdminPrivacyRequestController::class, 'handle'])->name('privacy-requests.handle');
        });
    });
