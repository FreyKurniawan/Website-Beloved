
<?php

use App\Http\Requests\Shop\CheckoutRequest;
use App\Http\Resources\Shop\CartItemResource;
use App\Http\Resources\Shop\OrderResource;
use App\Models\ExchangeRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

Route::middleware('web')
    ->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)
    ->prefix('shop')
    ->name('shop.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | CART
        |--------------------------------------------------------------------------
        */

        Route::get('/cart', function (Request $request, CartService $cart) {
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

        Route::post('/cart/items', function (Request $request, CartService $cart) {
            $validated = $request->validate([
                'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
                'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            ]);

            $variant = ProductVariant::with('product')
                ->findOrFail($validated['variant_id']);

            $result = $cart->add(
                $variant,
                (int) ($validated['quantity'] ?? 1)
            );

            return response()->json($result, $result['ok'] ? 200 : 422);
        })->name('cart.items.store');

        Route::patch('/cart/items/{variant}', function (
            Request $request,
            int $variant,
            CartService $cart
        ) {
            $validated = $request->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            ]);

            $result = $cart->updateQuantity(
                $variant,
                (int) $validated['quantity']
            );

            return response()->json($result, $result['ok'] ? 200 : 422);
        })->whereNumber('variant')->name('cart.items.update');

        Route::delete('/cart/items/{variant}', function (
            int $variant,
            CartService $cart
        ) {
            return response()->json($cart->remove($variant));
        })->whereNumber('variant')->name('cart.items.destroy');

        Route::put('/cart/selection', function (
            Request $request,
            CartService $cart
        ) {
            $validated = $request->validate([
                'variant_ids' => ['required', 'array'],
                'variant_ids.*' => ['required', 'integer'],
            ]);

            $cart->setSelectedIds($validated['variant_ids']);

            return response()->json([
                'message' => 'Pilihan item keranjang berhasil diperbarui.',
                'selected_ids' => $cart->selectedIds(),
            ]);
        })->name('cart.selection.update');

        Route::post('/cart/voucher', function (
            Request $request,
            CartService $cart
        ) {
            $validated = $request->validate([
                'code' => ['required', 'string', 'max:50'],
            ]);

            $summary = $cart->summary($request->user());

            $result = $cart->applyVoucher(
                $validated['code'],
                $request->user(),
                (int) $summary['subtotal']
            );

            return response()->json($result, $result['ok'] ? 200 : 422);
        })->name('cart.voucher.store');

        Route::delete('/cart/voucher', function (CartService $cart) {
            $cart->removeVoucher();

            return response()->json([
                'message' => 'Voucher berhasil dihapus.',
            ]);
        })->name('cart.voucher.destroy');


        /*
        |--------------------------------------------------------------------------
        | CHECKOUT, ORDERS, PAYMENT, REVIEW, EXCHANGE
        |--------------------------------------------------------------------------
        */

        Route::middleware('auth:sanctum')->group(function () {

            // Checkout
            Route::post('/checkout', function (
                CheckoutRequest $request,
                OrderService $orders
            ) {
                $order = $orders->createFromCart(
                    $request->user(),
                    $request->validated()
                );

                return response()->json([
                    'message' => 'Checkout berhasil dibuat.',
                    'data' => new OrderResource($order),
                ], 201);
            })->name('checkout.store');


            // Daftar pesanan milik pelanggan
            Route::get('/orders', function (Request $request) {
                $orders = Order::where('user_id', $request->user()->id)
                    ->with(['items', 'payment'])
                    ->latest('created_at')
                    ->paginate(10);

                return OrderResource::collection($orders);
            })->name('orders.index');


            // Detail pesanan
            Route::get('/orders/{order}', function (
                Request $request,
                Order $order
            ) {
                Gate::authorize('view', $order);

                $order->load(['items', 'payment', 'statusLogs']);

                return new OrderResource($order);
            })->name('orders.show');


            // Konfirmasi pembayaran simulasi
            Route::post('/orders/{order}/pay', function (
                Request $request,
                Order $order,
                OrderService $orders
            ) {
                Gate::authorize('pay', $order);

                $updated = $orders->markPaid($order, $request->user());

                return response()->json([
                    'message' => 'Pembayaran berhasil dikonfirmasi.',
                    'data' => new OrderResource($updated),
                ]);
            })->name('orders.pay');


            // Pembatalan pesanan
            Route::post('/orders/{order}/cancel', function (
                Request $request,
                Order $order,
                OrderService $orders
            ) {
                Gate::authorize('cancel', $order);

                $validated = $request->validate([
                    'reason' => ['required', 'string', 'min:5', 'max:255'],
                ]);

                $updated = $orders->cancelOrder(
                    $order,
                    $validated['reason'],
                    $request->user()
                );

                return response()->json([
                    'message' => 'Pesanan berhasil dibatalkan.',
                    'data' => new OrderResource($updated),
                ]);
            })->name('orders.cancel');


            // Konfirmasi pesanan diterima
            Route::post('/orders/{order}/confirm-received', function (
                Request $request,
                Order $order
            ) {
                Gate::authorize('confirmReceived', $order);

                DB::transaction(function () use ($order, $request) {
                    $lockedOrder = Order::whereKey($order->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedOrder->status !== 'shipped') {
                        abort(422, 'Pesanan belum dapat dikonfirmasi diterima.');
                    }

                    $lockedOrder->update([
                        'status' => 'delivered',
                        'delivered_at' => now(),
                    ]);

                    $lockedOrder->statusLogs()->create([
                        'status' => 'delivered',
                        'note' => 'Pelanggan mengonfirmasi pesanan telah diterima.',
                        'user_id' => $request->user()->id,
                    ]);
                });

                $order->refresh()->load(['items', 'payment', 'statusLogs']);

                return response()->json([
                    'message' => 'Pesanan berhasil dikonfirmasi diterima.',
                    'data' => new OrderResource($order),
                ]);
            })->name('orders.confirm-received');


            // Membuat ulasan produk
            Route::post('/reviews', function (Request $request) {
                $user = $request->user();

                $validated = $request->validate([
                    'order_item_id' => [
                        'required',
                        'integer',
                        'exists:order_items,id',
                    ],
                    'rating' => ['required', 'integer', 'min:1', 'max:5'],
                    'fit' => ['nullable', Rule::in(['small', 'true', 'large'])],
                    'highlights' => ['nullable', 'array'],
                    'highlights.*' => ['string', 'max:80'],
                    'body' => ['required', 'string', 'min:5', 'max:2000'],
                    'photo' => ['nullable', 'image', 'max:2048'],
                ]);

                $orderItem = OrderItem::with(['order', 'review'])
                    ->findOrFail($validated['order_item_id']);

                if (
                    ! $orderItem->order ||
                    (int) $orderItem->order->user_id !== (int) $user->id
                ) {
                    abort(403);
                }

                if ($orderItem->order->status !== 'delivered') {
                    abort(422, 'Ulasan hanya dapat diberikan setelah pesanan diterima.');
                }

                if (
                    $orderItem->review ||
                    Review::where('order_item_id', $orderItem->id)->exists()
                ) {
                    abort(422, 'Item ini sudah pernah diulas.');
                }

                $photoPath = $request->hasFile('photo')
                    ? $request->file('photo')->store('reviews', 'public')
                    : null;

                $highlights = array_values(array_filter(
                    array_map('strval', $validated['highlights'] ?? [])
                ));

                $review = DB::transaction(function () use (
                    $user,
                    $orderItem,
                    $validated,
                    $highlights,
                    $photoPath
                ) {
                    return Review::create([
                        'product_id' => $orderItem->product_id,
                        'user_id' => $user->id,
                        'order_item_id' => $orderItem->id,
                        'rating' => (int) $validated['rating'],
                        'fit' => $validated['fit'] ?? null,
                        'highlights' => ! empty($highlights) ? $highlights : null,
                        'body' => $validated['body'],
                        'photo_path' => $photoPath,
                        'size_bought' => $orderItem->size,
                    ]);
                });

                return response()->json([
                    'message' => 'Ulasan berhasil disimpan.',
                    'data' => $review,
                ], 201);
            })->name('reviews.store');

            $format = fn(Review $review) => $review->toArray()
                + ['fit_label' => Review::FIT_LABELS[$review->fit] ?? null];

            Route::get('/reviews', function (Request $request) use ($format) {
                $reviews = Review::where('user_id', $request->user()->id)->latest()->get();

                return response()->json(['data' => $reviews->map($format)]);
            })->name('reviews.index');

            Route::get('/reviews/{review}', function (Request $request, Review $review) use ($format) {
                abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

                return response()->json(['data' => $format($review)]);
            })->name('reviews.show');

            Route::put('/reviews/{review}', function (Request $request, Review $review) use ($format) {
                abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

                $review->update($request->validate([
                    'rating' => ['required', 'integer', 'min:1', 'max:5'],
                    'fit' => ['sometimes', 'nullable', Rule::in(array_keys(Review::FIT_LABELS))],
                    'highlights' => ['sometimes', 'nullable', 'array'],
                    'highlights.*' => ['string', 'max:80'],
                    'body' => ['required', 'string', 'min:5', 'max:2000'],
                ]));

                return response()->json(['data' => $format($review)]);
            })->name('reviews.update');

            Route::delete('/reviews/{review}', function (Request $request, Review $review) {
                abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

                if ($review->photo_path) {
                    Storage::disk('public')->delete($review->photo_path);
                }
                $review->delete();

                return response()->noContent();
            })->name('reviews.destroy');
            
            // 
            $format = fn(Review $review) => $review->toArray()
                + ['fit_label' => Review::FIT_LABELS[$review->fit] ?? null];

            Route::get('/reviews', function (Request $request) use ($format) {
                $reviews = Review::where('user_id', $request->user()->id)->latest()->get();

                return response()->json(['data' => $reviews->map($format)]);
            })->name('reviews.index');

            Route::get('/reviews/{review}', function (Request $request, Review $review) use ($format) {
                abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

                return response()->json(['data' => $format($review)]);
            })->name('reviews.show');

            Route::put('/reviews/{review}', function (Request $request, Review $review) use ($format) {
                abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

                $review->update($request->validate([
                    'rating' => ['required', 'integer', 'min:1', 'max:5'],
                    'fit' => ['sometimes', 'nullable', Rule::in(array_keys(Review::FIT_LABELS))],
                    'highlights' => ['sometimes', 'nullable', 'array'],
                    'highlights.*' => ['string', 'max:80'],
                    'body' => ['required', 'string', 'min:5', 'max:2000'],
                ]));

                return response()->json(['data' => $format($review)]);
            })->name('reviews.update');

            Route::delete('/reviews/{review}', function (Request $request, Review $review) {
                abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

                if ($review->photo_path) {
                    Storage::disk('public')->delete($review->photo_path);
                }
                $review->delete();

                return response()->noContent();
            })->name('reviews.destroy');

            // Pengajuan tukar ukuran
            Route::post('/exchanges', function (Request $request) {
                $user = $request->user();

                $validated = $request->validate([
                    'order_item_id' => [
                        'required',
                        'integer',
                        'exists:order_items,id',
                    ],
                    'desired_size' => ['required', 'string', 'max:10'],
                    'reason' => ['required', 'string', 'min:5', 'max:255'],
                ]);

                $orderItem = OrderItem::with(['order', 'product.variants'])
                    ->findOrFail($validated['order_item_id']);

                if (
                    ! $orderItem->order ||
                    (int) $orderItem->order->user_id !== (int) $user->id
                ) {
                    abort(403);
                }

                if (! in_array(
                    $orderItem->order->status,
                    ['delivered', 'shipped'],
                    true
                )) {
                    abort(422, 'Penukaran ukuran hanya dapat diajukan untuk pesanan yang sudah dikirim atau diterima.');
                }

                $existingPending = ExchangeRequest::where(
                    'order_item_id',
                    $orderItem->id
                )->where('status', 'pending')->exists();

                if ($existingPending) {
                    abort(422, 'Masih ada pengajuan tukar ukuran yang menunggu proses.');
                }

                $exchange = ExchangeRequest::create([
                    'order_id' => $orderItem->order_id,
                    'order_item_id' => $orderItem->id,
                    'user_id' => $user->id,
                    'desired_size' => strtoupper(trim($validated['desired_size'])),
                    'reason' => $validated['reason'],
                    'status' => 'pending',
                ]);

                return response()->json([
                    'message' => 'Pengajuan tukar ukuran berhasil dikirim.',
                    'data' => $exchange,
                ], 201);
            })->name('exchanges.store');
        });
    });
