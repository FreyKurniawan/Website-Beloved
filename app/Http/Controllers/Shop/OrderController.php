<?php

namespace App\Http\Controllers\Shop;

use Illuminate\Support\Facades\Gate;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $query = Order::where('user_id', $request->user()->id)
            ->with(['items.product.images', 'payment'])
            ->latest('created_at');

        if (is_string($status) && $status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('shop.orders.index', [
            'orders' => $orders,
            'currentStatus' => $status ?? 'all',
            'statusLabels' => Order::STATUS_LABELS,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'items.product.images',
            'items.review',
            'payment',
            'statusLogs.user',
            'exchangeRequests',
        ]);

        return view('shop.orders.show', [
            'order' => $order,
            'statusLabels' => Order::STATUS_LABELS,
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        try {
            $this->orders->cancelOrder($order, $validated['cancel_reason'], $request->user());

            return redirect()
                ->route('orders.show', $order)
                ->with('success', "Pesanan {$order->order_number} berhasil dibatalkan dan stok telah dikembalikan.");
        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first() ?? 'Pesanan tidak dapat dibatalkan.');
        }
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('confirmReceived', $order);

        DB::transaction(function () use ($order, $request) {
            $order->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);

            OrderStatusLog::create([
                'order_id' => $order->id,
                'status' => 'delivered',
                'note' => 'Pesanan dikonfirmasi diterima oleh pembeli.',
                'user_id' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} telah selesai. Anda sekarang bisa memberi ulasan.");
    }
}
