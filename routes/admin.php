<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StockController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\CampaignController;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::get('/produk/baru', [ProductController::class, 'create'])->name('products.create');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}/ubah', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/stok', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stok/ekspor', [StockController::class, 'export'])->name('stock.export');
    Route::get('/stok/{product}/riwayat', [StockController::class, 'history'])->name('stock.history');
    Route::post('/stok/{product}', [StockController::class, 'adjust'])->name('stock.adjust');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan/bahan/{material}/pesan', [ReportController::class, 'orderMaterial'])->name('materials.order');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/ekspor', [OrderController::class, 'export'])->name('orders.export');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::patch('/tukar-size/{exchange}', [OrderController::class, 'updateExchange'])->name('exchanges.update');

    Route::get('/pelanggan', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/pelanggan/{user}', [CustomerController::class, 'show'])->whereNumber('user')->name('customers.show');
    Route::patch('/pelanggan/{user}/tier', [CustomerController::class, 'updateTier'])->whereNumber('user')->name('customers.tier');

    Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/kampanye-hero', [CampaignController::class, 'update'])->name('campaign.update');

    Route::delete('/produk/{product}/foto/{image}', [ProductController::class, 'destroyImage'])
    ->name('products.images.destroy');
});