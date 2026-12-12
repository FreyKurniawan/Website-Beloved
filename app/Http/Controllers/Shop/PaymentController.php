<?php

namespace App\Http\Controllers\Shop;

use Illuminate\Support\Facades\Gate;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
    ) {}

    public function show(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['payment', 'items.product.images', 'statusLogs']);

        $payment = $order->payment;
        if ($payment && $payment->isExpired()) {
            $payment->update(['status' => 'expired']);
            $payment->refresh();
        }

        return view('shop.payment', [
            'order' => $order,
            'payment' => $payment,
        ]);
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('pay', $order);

        $order->load('payment');
        $payment = $order->payment;

        if ($order->status === 'cancelled' || $order->status === 'returned') {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Pesanan sudah dibatalkan atau diretur.');
        }

        if ($payment && $payment->isExpired()) {
            $payment->update(['status' => 'expired']);

            return redirect()
                ->route('payments.show', $order)
                ->with('error', 'Batas waktu pembayaran telah kedaluwarsa.');
        }

        $this->orders->markPaid($order, $request->user());

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Pembayaran untuk pesanan {$order->order_number} berhasil dikonfirmasi.");
    }
}
