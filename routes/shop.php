<?php
 
use Illuminate\Support\Facades\Route;
 
// PLACEHOLDER dari Anggota 1. Anggota 3 mengganti isi file ini.
Route::view('/keranjang', 'placeholder', ['title' => 'Keranjang'])->name('cart.index');
 
Route::middleware('auth')->group(function () {
    Route::view('/pesanan-saya', 'placeholder', ['title' => 'Pesanan Saya'])->name('orders.index');
});
