<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\ExchangeRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
 
class OrderController extends Controller
{
    public const TABS = [
        'pending' => ['Menunggu bayar', ['pending_payment']],
        'proses' => ['Perlu diproses', ['paid', 'qc', 'packed']],
        'dikirim' => ['Dikirim', ['shipped']],
        'selesai' => ['Selesai', ['delivered']],
        'retur' => ['Retur', ['returned']],
        'batal' => ['Dibatalkan', ['cancelled']],
    ];
 
    /** Transisi status yang diizinkan dari admin. */
    public const NEXT = [
        'pending_payment' => ['paid', 'cancelled'],
        'paid' => ['qc', 'cancelled'],
        'qc' => ['packed', 'cancelled'],
        'packed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered', 'returned'],
        'delivered' => ['returned'],
    ];
 
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', 'in:' . implode(',', array_keys(self::TABS))],
            'courier' => ['nullable', 'string', 'max:40'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
 
        $query = $this->filtered($filters)->with(['user', 'items'])->latest();
 
        $monthStart = now()->startOfMonth();
 
        return view('admin.orders.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'filters' => $filters,
            'tabs' => self::TABS,
            'tabCounts' => collect(self::TABS)->map(fn ($tab) => Order::whereIn('status', $tab[1])->count()),
            'allCount' => Order::count(),
            'monthCount' => Order::where('created_at', '>=', $monthStart)->count(),
            'deliveredCount' => Order::where('status', 'delivered')->where('created_at', '>=', $monthStart)->count(),
            'shippedCount' => Order::where('status', 'shipped')->count(),
            'toProcess' => Order::whereIn('status', ['paid', 'qc', 'packed'])->count(),
            'couriers' => Order::distinct()->orderBy('shipping_courier')->pluck('shipping_courier'),
        ]);
    }
 
    public function show(Order $order): View
    {
        $order->load(['items', 'user', 'payment', 'statusLogs', 'exchangeRequests.orderItem']);
 
        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => self::NEXT[$order->status] ?? [],
        ]);
    }
 
    public function updateStatus(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $allowed = self::NEXT[$order->status] ?? [];
 
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', $allowed ?: ['-'])],
            'tracking_number' => ['required_if:status,shipped', 'nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
 
        if ($data['status'] === 'shipped') {
            $order->update(['tracking_number' => $data['tracking_number']]);
        }
 
        $service->changeStatus($order, $data['status'], $data['note'] ?? null, auth()->id());
 
        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Status pesanan diubah menjadi ' . (Order::STATUS_LABELS[$data['status']] ?? $data['status']) . '.');
    }
 
    /** Admin menyetujui atau menolak pengajuan tukar size. */
    public function updateExchange(Request $request, ExchangeRequest $exchange): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);
 
        abort_unless($exchange->status === 'pending', 403);
 
        $exchange->update($data);
 
        return redirect()->route('admin.orders.show', $exchange->order)
            ->with('status', 'Pengajuan tukar size ' . ExchangeRequest::STATUS_LABELS[$data['status']] . '.');
    }
 
    /** Ekspor CSV mengikuti filter yang sedang aktif. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(['q', 'tab', 'courier', 'month']);
 
        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No. pesanan', 'Tanggal', 'Pelanggan', 'Total', 'Metode', 'Status', 'Kurir', 'Resi']);
 
            $this->filtered($filters)->with('user')->latest()->chunkById(200, function ($chunk) use ($out) {
                foreach ($chunk as $order) {
                    fputcsv($out, [
                        $order->order_number, $order->created_at->format('Y-m-d H:i'), $order->user->name,
                        $order->total, strtoupper($order->payment_method), $order->status_label,
                        $order->shipping_courier . ' ' . $order->shipping_service, $order->tracking_number,
                    ]);
                }
            });
 
            fclose($out);
        }, 'pesanan-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
 
    private function filtered(array $filters)
    {
        $query = Order::query();
 
        if (! empty($filters['tab'])) {
            $query->whereIn('status', self::TABS[$filters['tab']][1]);
        }
 
        if (! empty($filters['courier'])) {
            $query->where('shipping_courier', $filters['courier']);
        }
 
        if (! empty($filters['month'])) {
            $query->whereRaw("DATE_FORMAT(created_at, '%Y-%m') = ?", [$filters['month']]);
        }
 
        if (! empty($filters['q'])) {
            $term = '%' . ltrim($filters['q'], '#') . '%';
 
            $query->where(function ($q) use ($term) {
                $q->where('order_number', 'like', $term)
                  ->orWhere('tracking_number', 'like', $term)
                  ->orWhere('recipient_name', 'like', $term)
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
            });
        }
 
        return $query;
    }
}
