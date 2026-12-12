<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
    ) {}

    public function index(Request $request): View
    {
        $summary = $this->cart->summary($request->user());

        $suggestions = Product::live()
            ->with(['images', 'variants'])
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('shop.cart', [
            'summary' => $summary,
            'lines' => $summary['lines'],
            'selectedIds' => $summary['selected_ids'],
            'subtotal' => $summary['subtotal'],
            'discount' => $summary['discount'],
            'totalAfterDiscount' => $summary['total_after_discount'],
            'voucher' => $summary['voucher'],
            'suggestions' => $suggestions,
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'size' => ['nullable', 'string', 'max:10'],
            'color' => ['nullable', 'string', 'max:40'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $variant = null;

        if (! empty($validated['variant_id'])) {
            $variant = ProductVariant::with('product')->find($validated['variant_id']);
        } elseif (! empty($validated['product_id'])) {
            $query = ProductVariant::with('product')
                ->where('product_id', $validated['product_id'])
                ->where('stock', '>', 0);

            if (! empty($validated['color'])) {
                $query->where('color', $validated['color']);
            }
            if (! empty($validated['size'])) {
                $query->where('size', $validated['size']);
            }

            $variant = $query->orderBy('id')->first()
                ?? ProductVariant::with('product')->where('product_id', $validated['product_id'])->orderBy('id')->first();
        }

        if (! $variant) {
            return back()->with('error', 'Varian produk tidak ditemukan atau stok sedang kosong.');
        }

        $result = $this->cart->add($variant, (int) ($validated['quantity'] ?? 1));

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function update(Request $request, int $variantId): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $result = $this->cart->updateQuantity($variantId, (int) $validated['quantity']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function remove(int $variantId): RedirectResponse
    {
        $result = $this->cart->remove($variantId);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function select(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected' => ['nullable', 'array'],
            'selected.*' => ['integer'],
        ]);

        $this->cart->setSelectedIds($validated['selected'] ?? []);

        return back();
    }

    public function moveToWishlist(Request $request, int $variantId): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk memindahkan item ke wishlist.');
        }

        $result = $this->cart->moveToWishlist($variantId, $user);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function applyVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
        ]);

        $summary = $this->cart->summary($request->user());
        $result = $this->cart->applyVoucher($validated['code'], $request->user(), (int) $summary['subtotal']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function removeVoucher(): RedirectResponse
    {
        $this->cart->removeVoucher();

        return back()->with('success', 'Voucher dilepas.');
    }
}
