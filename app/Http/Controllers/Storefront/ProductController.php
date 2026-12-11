<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        abort_if($product->status === 'draft', 404);

        $product->load(['images', 'variants', 'category', 'drop', 'reviews.user']);

        $variantsByColor = $product->variants->groupBy('color');

        $reviewCount = $product->reviews->count();
        $average = $reviewCount ? round($product->reviews->avg('rating'), 1) : null;

        $distribution = collect([5, 4, 3, 2, 1])->mapWithKeys(function ($star) use ($product, $reviewCount) {
            $share = $reviewCount
                ? round($product->reviews->where('rating', $star)->count() / $reviewCount * 100)
                : 0;

            return [$star => $share];
        });

        $related = Product::live()
            ->where('id', '!=', $product->id)
            ->with(['images', 'variants', 'category'])
            ->inRandomOrder()
            ->limit(3)
            ->get();

        $canBuy = $product->status === 'live' && $product->total_stock > 0;

        return view('storefront.product', [
            'product' => $product,
            'variantsByColor' => $variantsByColor,
            'reviewCount' => $reviewCount,
            'average' => $average,
            'distribution' => $distribution,
            'related' => $related,
            'canBuy' => $canBuy,
            'wishlisted' => $product->isWishlistedBy(Auth::user()),
            'recommendedSize' => $this->recommendSize(),
        ]);
    }

    /** Rekomendasi: ukuran favorit pada profil, atau perkiraan dari tinggi badan. */
    private function recommendSize(): ?string
    {
        $user = Auth::user();

        if ($user?->favorite_size) {
            return $user->favorite_size;
        }

        $height = $user?->height_cm;

        if (! $height) {
            return null;
        }

        return match (true) {
            $height < 165 => 'S',
            $height < 175 => 'M',
            $height < 185 => 'L',
            default => 'XL',
        };
    }
}
