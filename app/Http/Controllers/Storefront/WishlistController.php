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
        $items = $request->user()
            ->wishlistItems()
            ->with(['product.images', 'product.variants', 'product.category'])
            ->latest()
            ->get()
            ->filter(fn ($item) => $item->product !== null);

        $available = Product::live()
            ->whereNotIn('id', $items->pluck('product_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('storefront.wishlist', compact('items', 'available'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'preferred_size' => ['nullable', 'string', 'max:5'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        WishlistItem::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $data['product_id']],
            ['preferred_size' => $data['preferred_size'] ?? null, 'note' => $data['note'] ?? null],
        );

        return back()->with('status', 'Produk disimpan ke wishlist.');
    }

    public function update(Request $request, WishlistItem $item): RedirectResponse
    {
        $this->owned($request, $item);

        $item->update($request->validate([
            'preferred_size' => ['nullable', 'string', 'max:5'],
            'note' => ['nullable', 'string', 'max:150'],
        ]));

        return back()->with('status', 'Wishlist diperbarui.');
    }

    public function destroy(Request $request, WishlistItem $item): RedirectResponse
    {
        $this->owned($request, $item);
        $item->delete();

        return back()->with('status', 'Produk dihapus dari wishlist.');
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

    private function owned(Request $request, WishlistItem $item): void
    {
        abort_unless($item->user_id === $request->user()->id, 403);
    }
}
