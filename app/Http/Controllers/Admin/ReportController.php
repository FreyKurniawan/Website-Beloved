<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialTrend;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
 
class ReportController extends Controller
{
    /** Status pesanan yang dihitung sebagai pendapatan. */
    public const REVENUE_STATUSES = ['paid', 'qc', 'packed', 'shipped', 'delivered'];
 
    public function index(Request $request): View
    {
        $months = in_array((int) $request->query('bulan'), [3, 6, 12], true) ? (int) $request->query('bulan') : 6;
        $from = now()->subMonthsNoOverflow($months - 1)->startOfMonth();
 
        $rows = Order::whereIn('status', self::REVENUE_STATUSES)
            ->where('created_at', '>=', $from)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(total) as revenue, COUNT(*) as orders")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->keyBy('ym');
 
        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $from->copy()->addMonthsNoOverflow($i);
            $row = $rows->get($month->format('Y-m'));
 
            $series[] = [
                'label' => $month->translatedFormat('M y'),
                'revenue' => (int) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        }
 
        [$points, $polyline] = $this->chartPoints($series);
 
        $totalRevenue = array_sum(array_column($series, 'revenue'));
        $totalOrders = array_sum(array_column($series, 'orders'));
 
        $items = fn () => DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.created_at', '>=', $from);
 
        $profit = (int) $items()
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->sum(DB::raw('(order_items.price - products.cost_price) * order_items.quantity'));
 
        $soldQty = (int) $items()->whereIn('orders.status', self::REVENUE_STATUSES)->sum('order_items.quantity');
 
        $top = $items()
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.id as product_id, products.name, SUM(order_items.quantity) as qty, SUM(order_items.subtotal) as revenue')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();
 
        $returned = $items()
            ->where('orders.status', 'returned')
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as qty')
            ->pluck('qty', 'product_id');
 
        $byCategory = $items()
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->groupBy('categories.name')
            ->selectRaw('categories.name, SUM(order_items.subtotal) as revenue')
            ->orderByDesc('revenue')
            ->get();
 
        [$trendLabels, $trendSeries] = $this->trendChart();
 
        return view('admin.reports.index', [
            'months' => $months,
            'series' => $series,
            'points' => $points,
            'polyline' => $polyline,
            'totalRevenue' => $totalRevenue,
            'totalOrders' => $totalOrders,
            'avgOrder' => $totalOrders > 0 ? intdiv($totalRevenue, $totalOrders) : 0,
            'profit' => $profit,
            'soldQty' => $soldQty,
            'top' => $top,
            'returned' => $returned,
            'byCategory' => $byCategory,
            'categoryTotal' => max(1, (int) $byCategory->sum('revenue')),
            'activeModels' => Product::where('status', 'live')->count(),
            'avgRating' => round((float) Review::avg('rating'), 1),
            'reviewCount' => Review::count(),
            'trendLabels' => $trendLabels,
            'trendSeries' => $trendSeries,
            'materials' => Material::orderByRaw("FIELD(priority, 'tinggi', 'naik', 'sedang')")->get(),
        ]);
    }
 
    /** Mencatat bahwa bahan sudah dipesan ke vendor (tombol Pesan bahan). */
    public function orderMaterial(Material $material): RedirectResponse
    {
        $material->update(['ordered_at' => now()]);
 
        return back()->with('status', 'Pemesanan bahan ' . $material->name . ' dicatat.');
    }
 
    /** Titik grafik garis dalam koordinat SVG 640 x 220. */
    private function chartPoints(array $series): array
    {
        $width = 640;
        $height = 220;
        $pad = 28;
        $max = max(1, max(array_column($series, 'revenue')));
        $count = count($series);
 
        $points = [];
        foreach ($series as $i => $item) {
            $x = $pad + ($count > 1 ? $i * ($width - 2 * $pad) / ($count - 1) : 0);
            $y = $height - $pad - ($item['revenue'] / $max) * ($height - 2 * $pad);
 
            $points[] = ['x' => round($x, 1), 'y' => round($y, 1)] + $item;
        }
 
        $polyline = implode(' ', array_map(fn ($p) => $p['x'] . ',' . $p['y'], $points));
 
        return [$points, $polyline];
    }
 
    /** Grafik tren minat bahan: satu garis per bahan, skala yang sama. */
    private function trendChart(): array
    {
        $trends = MaterialTrend::with('material')->orderBy('month')->get()->groupBy('material_id');
 
        if ($trends->isEmpty()) {
            return [[], []];
        }
 
        $width = 640;
        $height = 220;
        $pad = 28;
        $max = max(1, (int) MaterialTrend::max('volume'));
        $labels = $trends->first()->map(fn ($t) => $t->month->translatedFormat('M y'))->all();
        $count = count($labels);
        $palette = ['#121314', '#0a84c6', '#8a8a8a'];
 
        $series = [];
        $index = 0;
 
        foreach ($trends as $rows) {
            $points = [];
 
            foreach ($rows->values() as $k => $row) {
                $x = $pad + ($count > 1 ? $k * ($width - 2 * $pad) / ($count - 1) : 0);
                $y = $height - $pad - ($row->volume / $max) * ($height - 2 * $pad);
                $points[] = round($x, 1) . ',' . round($y, 1);
            }
 
            $first = (int) $rows->first()->volume;
            $last = (int) $rows->last()->volume;
 
            $series[] = [
                'name' => $rows->first()->material->name,
                'color' => $palette[$index % 3],
                'dash' => $index % 3 === 2,
                'points' => implode(' ', $points),
                'growth' => $first > 0 ? (int) round(($last - $first) / $first * 100) : 0,
            ];
 
            $index++;
        }
 
        return [$labels, $series];
    }
}
