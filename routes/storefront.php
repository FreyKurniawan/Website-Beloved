<?php
 
use Illuminate\Support\Facades\Route;
 
// PLACEHOLDER dari Anggota 1. Anggota 2 mengganti isi file ini.
Route::view('/', 'placeholder', ['title' => 'Beranda'])->name('home');
Route::view('/rilis-terbaru', 'placeholder', ['title' => 'Rilis Terbaru'])->name('drops.index');
Route::view('/katalog', 'placeholder', ['title' => 'Katalog'])->name('catalog.index');
Route::view('/galeri-gaya', 'placeholder', ['title' => 'Galeri Gaya'])->name('gallery.index');
Route::view('/arsip', 'placeholder', ['title' => 'Arsip'])->name('archive.index');
Route::view('/wishlist', 'placeholder', ['title' => 'Wishlist'])->name('wishlist.index');
