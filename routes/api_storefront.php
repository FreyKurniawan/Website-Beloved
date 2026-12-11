<?php

use App\Http\Controllers\Api\Storefront\ProductController;
use App\Http\Controllers\Api\Storefront\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('wishlist', WishlistController::class);
});