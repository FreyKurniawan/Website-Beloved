<?php

use App\Http\Resources\Shop\CartItemResource;
use App\Http\Resources\Shop\OrderResource;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::prefix('shop')->name('api.shop.')->group(function () {
    Route::get('/cart', function (Request $request, CartService $cart): JsonResponse {
        $summary = $cart->summary($request->user());

        return response()->json([
            'data' => [
                'count' => $cart->count(),
                'items' => CartItemResource::collection($summary['lines']),
                'selected_ids' => $summary['selected_ids'],
                'subtotal' => $summary['subtotal'],
                'voucher_code' => $summary['voucher']?->code,
                'discount_amount' => $summary['discount'],
                'total_after_discount' => $summary['total_after_discount'],
            ],
        ]);
    })->name('cart.index');

    Route::post('/cart/items', function (Request $request, CartService $cart): JsonResponse {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $variant = ProductVariant::with('product')->findOrFail($validated['variant_id']);
        $result = $cart->add($variant, (int) ($validated['quantity'] ?? 1));

        return response()->json([
            'ok' => $result['ok'],
            'message' => $result['message'],
            'count' => $cart->count(),
        ], $result['ok'] ? 200 : 422);
    })->name('cart.items.store');

    Route::middleware('auth')->group(function () {
        Route::get('/orders', function (Request $request) {
            $orders = Order::where('user_id', $request->user()->id)
                ->with(['items', 'payment'])
                ->latest('created_at')
                ->paginate(10);

            return OrderResource::collection($orders);
        })->name('orders.index');

        Route::get('/orders/{order}', function (Request $request, Order $order) {
            $this->authorize('view', $order);
            $order->load(['items', 'payment']);

            return new OrderResource($order);
        })->name('orders.show');

        Route::post('/orders/{order}/pay', function (Request $request, Order $order, OrderService $orders): JsonResponse {
            $this->authorize('pay', $order);
            $updated = $orders->markPaid($order, $request->user());

            return response()->json([
                'message' => 'Pembayaran berhasil dikonfirmasi.',
                'data' => new OrderResource($updated),
            ]);
        })->name('orders.pay');
    });
});
