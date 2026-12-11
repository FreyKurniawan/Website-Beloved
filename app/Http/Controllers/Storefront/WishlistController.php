<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $products = $request->user()
            ->wishlistItems()
            ->with(['product.images', 'product.variants', 'product.category'])
            ->latest()
            ->get()
            ->pluck('product')
            ->filter();

        return view('storefront.wishlist', compact('products'));
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $item = WishlistItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->delete();

            return back()->with('status', $product->name . ' dihapus dari wishlist.');
        }

        WishlistItem::create(['user_id' => $request->user()->id, 'product_id' => $product->id]);

        return back()->with('status', $product->name . ' disimpan ke wishlist.');
    }
}
