<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Models\ShippingService;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $summary = $this->cart->summary($user);

        $selectedLines = $summary['selected_lines'];
        if ($selectedLines->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Pilih minimal satu item di keranjang sebelum melanjutkan ke checkout.');
        }

        $addresses = $user->addresses()
            ->orderByDesc('is_primary')
            ->latest('id')
            ->get();

        $shippingServices = ShippingService::where('is_active', true)
            ->orderBy('fee')
            ->get();

        $subtotal = (int) $summary['subtotal'];
        $discount = (int) $summary['discount'];
        $afterDiscount = max(0, $subtotal - $discount);
        $defaultService = $shippingServices->first();
        $estimatedShipping = $defaultService
            ? $this->orders->calculateShippingFee($defaultService, $afterDiscount)
            : 0;
        $estimatedInsurance = $this->orders->calculateInsurance($afterDiscount, false);

        return view('shop.checkout', [
            'summary' => $summary,
            'selectedLines' => $selectedLines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'afterDiscount' => $afterDiscount,
            'voucher' => $summary['voucher'],
            'addresses' => $addresses,
            'primaryAddress' => $addresses->firstWhere('is_primary', true) ?? $addresses->first(),
            'shippingServices' => $shippingServices,
            'estimatedShipping' => $estimatedShipping,
            'estimatedInsurance' => $estimatedInsurance,
            'estimatedTotal' => $afterDiscount + $estimatedShipping + $estimatedInsurance,
            'freeShippingMin' => (int) config('shop.free_shipping_min', 500000),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        try {
            $order = $this->orders->createFromCart(
                $request->user(),
                $request->validated()
            );

            return redirect()
                ->route('orders.show', $order)
                ->with('success', "Pesanan {$order->order_number} berhasil dibuat.");
        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('error', collect($e->errors())->flatten()->first() ?? 'Checkout gagal diproses.');
        }
    }
}
