<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Drop;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;
 
class DashboardController extends Controller
{
    public function index(): View
    {
        $revenueStatuses = ReportController::REVENUE_STATUSES;
 
        $monthStart = now()->startOfMonth();
        $prevStart = now()->subMonthNoOverflow()->startOfMonth();
 
        $revenue = (int) Order::whereIn('status', $revenueStatuses)->where('created_at', '>=', $monthStart)->sum('total');
        $prevRevenue = (int) Order::whereIn('status', $revenueStatuses)
            ->whereBetween('created_at', [$prevStart, $monthStart])
            ->sum('total');
 
        $growth = $prevRevenue > 0 ? round(($revenue - $prevRevenue) / $prevRevenue * 100, 1) : null;
 
        $critical = Product::with('variants')
            ->where('status', 'live')
            ->get()
            ->filter(fn ($p) => $p->total_stock < Product::LOW_STOCK)
            ->sortBy('total_stock')
            ->take(5);
 
        return view('admin.dashboard', [
            'revenue' => $revenue,
            'growth' => $growth,
            'activeOrders' => Order::whereIn('status', ['paid', 'qc', 'packed', 'shipped'])->count(),
            'toProcess' => Order::whereIn('status', ['paid', 'qc', 'packed'])->count(),
            'customers' => User::where('role', 'customer')->count(),
            'tier2Plus' => User::where('role', 'customer')->where('tier', '>=', 2)->count(),
            'nextDrop' => Drop::status('upcoming')->orderBy('release_at')->first(),
            'recent' => Order::with(['user', 'items'])->latest()->limit(5)->get(),
            'critical' => $critical,
        ]);
    }
}
