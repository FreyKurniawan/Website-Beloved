<?php
 
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PasswordResetController;
 
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
    // Lupa kata sandi 
    Route::get('/lupa-sandi', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'send'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/lupa-sandi/verifikasi', [PasswordResetController::class, 'verifyForm'])->name('password.verify');
    Route::post('/lupa-sandi/kirim-ulang', [PasswordResetController::class, 'resend'])
        ->middleware('throttle:5,1')->name('password.resend');
    Route::put('/lupa-sandi/verifikasi', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1')->name('password.update');
    Route::get('/lupa-sandi/selesai', [PasswordResetController::class, 'done'])->name('password.done');

});
 
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
 
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/akun', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/akun/alamat', [AccountController::class, 'updateAddress'])->name('account.address');
    Route::put('/akun/sandi', [AccountController::class, 'updatePassword'])->name('account.password');

    Route::resource('akun/alamat-saya', AddressController::class)
        ->parameters(['alamat-saya' => 'address'])
        ->names('addresses')
        ->except('show');

    Route::patch('/akun/alamat-saya/{address}/utama', [AddressController::class, 'primary'])
        ->whereNumber('address')
        ->name('addresses.primary');
});
 
Route::middleware(['auth', 'role:admin'])->prefix('admin/akun')->name('admin.account.')->group(function () {
    Route::get('/', [AccountController::class, 'adminEdit'])->name('edit');
    Route::put('/profil', [AccountController::class, 'adminUpdateProfile'])->name('profile');
    Route::put('/sandi', [AccountController::class, 'updatePassword'])->name('password');
});
 
require __DIR__ . '/storefront.php';  // milik Anggota 2
require __DIR__ . '/shop.php';        // milik Anggota 3
require __DIR__ . '/admin.php';       // milik Anggota 4
