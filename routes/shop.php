<?php

use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\ExchangeController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\PaymentController;
use App\Http\Controllers\Shop\ReviewController;
use Illuminate\Support\Facades\Route;

// Keranjang belanja (session-based, bisa diakses guest maupun user login)
Route::prefix('keranjang')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/tambah', [CartController::class, 'add'])->name('add');
    Route::patch('/{variantId}', [CartController::class, 'update'])->whereNumber('variantId')->name('update');
    Route::delete('/{variantId}', [CartController::class, 'remove'])->whereNumber('variantId')->name('remove');
    Route::post('/pilih', [CartController::class, 'select'])->name('select');
    Route::post('/{variantId}/wishlist', [CartController::class, 'moveToWishlist'])->whereNumber('variantId')->name('wishlist');
    Route::post('/voucher', [CartController::class, 'applyVoucher'])->name('voucher.apply');
    Route::delete('/voucher', [CartController::class, 'removeVoucher'])->name('voucher.remove');
});

// Checkout, Pembayaran, Pesanan, Ulasan & Tukar Ukuran
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/pembayaran/{order}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/pembayaran/{order}/konfirmasi', [PaymentController::class, 'confirm'])->name('payments.confirm');

    Route::prefix('pesanan-saya')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::post('/{order}/batal', [OrderController::class, 'cancel'])->name('cancel');
        Route::post('/{order}/selesai', [OrderController::class, 'complete'])->name('complete');
    });

    Route::post('/ulasan', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/tukar-ukuran', [ExchangeController::class, 'store'])->name('exchanges.store');
    
    Route::get('/ulasan-saya', [ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/ulasan/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/ulasan/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/ulasan/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});
