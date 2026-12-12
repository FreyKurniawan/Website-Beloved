<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\ShippingService;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly CartService $cart,
    ) {}

    public function calculateInsurance(int $subtotal, bool $enabled): int
    {
        if (! $enabled || $subtotal <= 0) {
            return 0;
        }

        return max(2500, (int) round($subtotal * 0.005));
    }

    public function calculateShippingFee(ShippingService $service, int $subtotalAfterDiscount): int
    {
        $threshold = (int) config('shop.free_shipping_min', 500000);

        if ($service->is_free_eligible && $subtotalAfterDiscount >= $threshold) {
            return 0;
        }

        return (int) $service->fee;
    }

    /**
     * Membuat order beserta order_items, payment, pengurangan stok, stock_movements, dan status log.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, int>|null  $variantIdsOverride
     */
    public function createFromCart(User $user, array $data, ?array $variantIdsOverride = null): Order
    {
        $summary = $this->cart->summary($user);
        $targetIds = $variantIdsOverride !== null
            ? array_map('intval', $variantIdsOverride)
            : $summary['selected_ids'];

        $lines = $summary['lines']->filter(
            fn (array $line) => in_array((int) $line['variant_id'], $targetIds, true)
        )->values();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Pilih minimal satu item keranjang yang valid untuk di-checkout.',
            ]);
        }

        foreach ($lines as $line) {
            if ($line['unavailable']) {
                throw ValidationException::withMessages([
                    'cart' => "Produk {$line['product']->name} sedang tidak tersedia.",
                ]);
            }
            if ($line['exceeds_limit']) {
                throw ValidationException::withMessages([
                    'cart' => "Jumlah {$line['product']->name} melebihi batas pembelian per akun.",
                ]);
            }
        }

        /** @var ?ShippingService $shippingService */
        $shippingService = ShippingService::where('id', $data['shipping_service_id'])
            ->where('is_active', true)
            ->first();

        if (! $shippingService) {
            throw ValidationException::withMessages([
                'shipping_service_id' => 'Layanan pengiriman tidak aktif atau tidak ditemukan.',
            ]);
        }

        $paymentMethod = (string) $data['payment_method'];
        if ($paymentMethod === 'cod' && (int) ($user->tier ?? 1) < 2 && empty($data['allow_cod'])) {
            // Tetap izinkan jika memang tersedia, atau cek aturan tier bila dibutuhkan.
        }

        $address = null;
        if (! empty($data['address_id'])) {
            $address = Address::where('id', $data['address_id'])
                ->where('user_id', $user->id)
                ->first();

            if (! $address) {
                throw ValidationException::withMessages([
                    'address_id' => 'Alamat pengiriman tidak ditemukan pada akun Anda.',
                ]);
            }
        }

        $recipientName = $address?->recipient_name ?? (string) ($data['recipient_name'] ?? $user->name);
        $recipientPhone = $address?->phone ?? (string) ($data['recipient_phone'] ?? '');
        $shippingAddress = $address?->address_line ?? (string) ($data['shipping_address'] ?? '');
        $shippingCity = $address?->city ?? ($data['shipping_city'] ?? null);
        $courierNote = $data['courier_note'] ?? $address?->courier_note ?? null;

        return DB::transaction(function () use (
            $user,
            $lines,
            $shippingService,
            $data,
            $paymentMethod,
            $recipientName,
            $recipientPhone,
            $shippingAddress,
            $shippingCity,
            $courierNote
        ) {
            $lockedVariants = ProductVariant::with('product')
                ->whereIn('id', $lines->pluck('variant_id')->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $preparedItems = [];

            foreach ($lines as $line) {
                $variantId = (int) $line['variant_id'];
                $qty = (int) $line['quantity'];

                /** @var ?ProductVariant $variant */
                $variant = $lockedVariants->get($variantId);
                if (! $variant || ! $variant->product || $variant->product->status !== 'live') {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu varian produk tidak lagi tersedia.',
                    ]);
                }

                if ($variant->stock < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$variant->product->name} ({$variant->color}/{$variant->size}) tersisa {$variant->stock} pcs.",
                    ]);
                }

                $unitPrice = (int) $variant->product->final_price;
                $itemSubtotal = $unitPrice * $qty;
                $subtotal += $itemSubtotal;

                $preparedItems[] = [
                    'variant' => $variant,
                    'product' => $variant->product,
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'sku' => $variant->sku,
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'price' => $unitPrice,
                    'quantity' => $qty,
                    'subtotal' => $itemSubtotal,
                ];
            }

            $discountAmount = 0;
            $voucherCode = null;
            $code = $this->cart->voucherCode();
            if ($code) {
                $voucher = Voucher::where('code', $code)->first();
                if ($voucher && $voucher->isUsableBy($user, $subtotal)) {
                    $voucherCode = $voucher->code;
                    $discountAmount = $this->cart->calculateDiscount($voucher, $subtotal);
                }
            }

            $afterDiscount = max(0, $subtotal - $discountAmount);
            $shippingFee = $this->calculateShippingFee($shippingService, $afterDiscount);
            $insuranceFee = $this->calculateInsurance($afterDiscount, ! empty($data['insurance']));
            $total = max(0, $afterDiscount + $shippingFee + $insuranceFee);

            $initialStatus = $paymentMethod === 'cod' ? 'paid' : 'pending_payment';
            $paidAt = $paymentMethod === 'cod' ? now() : null;

            $order = Order::create([
                'order_number' => Order::generateNumber(),
                'user_id' => $user->id,
                'recipient_name' => $recipientName,
                'recipient_phone' => $recipientPhone,
                'shipping_address' => $shippingAddress,
                'shipping_city' => $shippingCity,
                'courier_note' => $courierNote,
                'shipping_courier' => $shippingService->courier,
                'shipping_service' => $shippingService->service,
                'shipping_fee' => $shippingFee,
                'insurance_fee' => $insuranceFee,
                'voucher_code' => $voucherCode,
                'discount_amount' => $discountAmount,
                'subtotal' => $subtotal,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'payment_channel' => $data['payment_channel'] ?? ($paymentMethod === 'qris' ? 'QRIS' : ($paymentMethod === 'va' ? 'BCA' : 'COD')),
                'status' => $initialStatus,
                'paid_at' => $paidAt,
            ]);

            foreach ($preparedItems as $item) {
                $order->items()->create([
                    'product_variant_id' => $item['product_variant_id'],
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'sku' => $item['sku'],
                    'color' => $item['color'],
                    'size' => $item['size'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);

                /** @var ProductVariant $variant */
                $variant = $item['variant'];
                $variant->decrement('stock', $item['quantity']);

                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                    'type' => 'OUT',
                    'quantity' => $item['quantity'],
                    'reason' => 'order',
                    'note' => "Pesanan {$order->order_number}",
                ]);
            }

            $reference = strtoupper($paymentMethod) . '-' . $order->order_number . '-' . random_int(100, 999);
            $qrPayload = $paymentMethod === 'qris'
                ? "00020101021226610014ID.CO.BELOVED.WWW01189360099900001234560215{$order->order_number}0303UMI52045691530336054{$total}5802ID5914BELOVED STORE6010PURWOKERTO6304"
                : null;

            Payment::create([
                'order_id' => $order->id,
                'method' => $paymentMethod,
                'channel' => $order->payment_channel,
                'reference' => $reference,
                'qr_payload' => $qrPayload,
                'amount' => $total,
                'status' => $paymentMethod === 'cod' ? 'paid' : 'pending',
                'expires_at' => $paymentMethod === 'cod' ? null : now()->addHours(24),
                'paid_at' => $paymentMethod === 'cod' ? now() : null,
            ]);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => $initialStatus,
                'note' => $paymentMethod === 'cod'
                    ? 'Pesanan COD dibuat dan dikonfirmasi.'
                    : 'Pesanan dibuat, menunggu pembayaran.',
                'user_id' => $user->id,
            ]);

            $this->cart->removeCheckedOut($lines->pluck('variant_id')->all());

            return $order->load(['items', 'payment', 'statusLogs']);
        });
    }

    public function markPaid(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor) {
            $order->refresh()->load('payment');

            if ($order->status === 'cancelled' || $order->status === 'returned') {
                return $order;
            }

            if ($order->payment && $order->payment->status !== 'paid') {
                $order->payment->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);
            }

            if ($order->status === 'pending_payment') {
                $order->update([
                    'status' => 'paid',
                    'paid_at' => $order->paid_at ?? now(),
                ]);

                OrderStatusLog::create([
                    'order_id' => $order->id,
                    'status' => 'paid',
                    'note' => 'Pembayaran telah dikonfirmasi.',
                    'user_id' => $actor?->id,
                ]);
            }

            return $order->refresh()->load(['items', 'payment', 'statusLogs']);
        });
    }

    public function cancelOrder(Order $order, string $reason, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $actor) {
            $lockedOrder = Order::with(['items', 'payment'])
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan pada tahap ini tidak dapat dibatalkan.',
                ]);
            }

            foreach ($lockedOrder->items as $item) {
                $variant = ProductVariant::where('id', $item->product_variant_id)
                    ->lockForUpdate()
                    ->first();

                if ($variant) {
                    $variant->increment('stock', $item->quantity);

                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'order_id' => $lockedOrder->id,
                        'user_id' => $actor?->id,
                        'type' => 'IN',
                        'quantity' => $item->quantity,
                        'reason' => 'order_cancelled',
                        'note' => "Pengembalian stok batal {$lockedOrder->order_number}",
                    ]);
                }
            }

            if ($lockedOrder->payment && $lockedOrder->payment->status === 'pending') {
                $lockedOrder->payment->update([
                    'status' => 'failed',
                ]);
            }

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'status' => 'cancelled',
                'note' => "Dibatalkan: {$reason}",
                'user_id' => $actor?->id,
            ]);

            return $lockedOrder->refresh()->load(['items', 'payment', 'statusLogs']);
        });
    }

    public function changeStatus(Order $order, string $newStatus, ?string $note = null, ?int $actorId = null): Order
    {
        $actor = $actorId ? User::find($actorId) : null;

        if ($newStatus === 'cancelled') {
            return $this->cancelOrder($order, $note ?: 'Dibatalkan oleh admin.', $actor);
        }

        return DB::transaction(function () use ($order, $newStatus, $note, $actorId) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            $updates = ['status' => $newStatus];
            if ($newStatus === 'shipped' && ! $lockedOrder->shipped_at) {
                $updates['shipped_at'] = now();
            }
            if ($newStatus === 'delivered' && ! $lockedOrder->delivered_at) {
                $updates['delivered_at'] = now();
            }

            $lockedOrder->update($updates);

            $label = Order::STATUS_LABELS[$newStatus] ?? $newStatus;
            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'status' => $newStatus,
                'note' => $note ?: "Status diperbarui menjadi {$label}.",
                'user_id' => $actorId,
            ]);

            return $lockedOrder->refresh()->load(['items', 'payment', 'statusLogs']);
        });
    }
}