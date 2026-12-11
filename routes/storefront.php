<?php

use App\Http\Controllers\Storefront\ArchiveController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\DropController;
use App\Http\Controllers\Storefront\GalleryController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/rilis-terbaru', [DropController::class, 'index'])->name('drops.index');
Route::post('/rilis-terbaru/{drop}/reservasi', [DropController::class, 'reserve'])
    ->middleware('auth')
    ->name('drops.reserve');

Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produk/{product}', [ProductController::class, 'show'])->name('products.show');

Route::get('/arsip', [ArchiveController::class, 'index'])->name('archive.index');
Route::get('/galeri-gaya', [GalleryController::class, 'index'])->name('gallery.index');

Route::middleware('auth')->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::put('/wishlist/{item}', [WishlistController::class, 'update'])->whereNumber('item')->name('wishlist.update');
    Route::delete('/wishlist/{item}', [WishlistController::class, 'destroy'])->whereNumber('item')->name('wishlist.destroy');
});
