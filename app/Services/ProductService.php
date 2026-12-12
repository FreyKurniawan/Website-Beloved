<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /**
     * Hapus permanen produk yang belum pernah dipesan.
     *
     * @throws DomainException bila produk sudah memiliki riwayat pesanan
     */
    public function delete(Product $product): void
    {
        if (OrderItem::where('product_id', $product->id)->exists()) {
            throw new DomainException(
                'Produk sudah pernah dipesan sehingga tidak dapat dihapus. Ubah statusnya menjadi archived.'
            );
        }

        $paths = $product->images()->pluck('path');

        DB::transaction(function () use ($product) {
            StockMovement::whereIn('product_variant_id', $product->variants()->pluck('id'))->delete();
            $product->delete();
        });

        foreach ($paths as $path) {
            Storage::disk('public')->delete($path);
        }
    }
}
