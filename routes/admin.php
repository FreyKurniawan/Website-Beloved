<?php
 
use Illuminate\Support\Facades\Route;
 
// PLACEHOLDER dari Anggota 1. Anggota 4 mengganti isi file ini.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'placeholder', ['title' => 'Ringkasan Admin'])->name('dashboard');
});
