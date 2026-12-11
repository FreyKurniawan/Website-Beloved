<?php

use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::patch('/addresses/{address}/primary', [AddressController::class, 'primary'])
            ->whereNumber('address')->name('addresses.primary');
        Route::apiResource('addresses', AddressController::class);
    });

    require __DIR__ . '/api_storefront.php'; // milik Anggota 2
    require __DIR__ . '/api_shop.php';       // milik Anggota 3
    require __DIR__ . '/api_admin.php';      // milik Anggota 4
});
