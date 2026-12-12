<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
 
class StockController extends Controller
{
    public const REASONS = [
        'restock' => 'Restock barang baru masuk',
        'koreksi' => 'Koreksi hasil stok opname',
        'rusak' => 'Barang rusak atau cacat',
        'retur' => 'Retur pelanggan',
        'lainnya' => 'Lainnya',
    ];
 
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'stock' => ['nullable', 'in:aman,kritis,habis'],
            'live_drop' => ['nullable', 'boolean'],
        ]);
 
        $query = Product::with(['variants', 'images', 'drop'])
            ->whereIn('status', ['live', 'locked'])
            ->search($filters['q'] ?? null);
 
        $sql = ProductController::STOCK_SQL;
 
        match ($filters['stock'] ?? null) {
            'habis' => $query->whereRaw("$sql = 0"),
            'kritis' => $query->whereRaw("$sql > 0 and $sql < ?", [Product::LOW_STOCK]),
            'aman' => $query->whereRaw("$sql >= ?", [Product::LOW_STOCK]),
            default => null,
        };
 
        if ($request->boolean('live_drop')) {
            $query->whereHas('drop', fn ($d) => $d->where('status', 'live'));
        }
 
        $live = Product::live()->with('variants')->get();
        $capacity = max(1, (int) StoreSetting::get('warehouse_capacity', 2000));
        $allUnits = (int) ProductVariant::sum('stock');
 
        return view('admin.stock.index', [
            'products' => $query->orderBy('name')->paginate(6)->withQueryString(),
            'filters' => $filters,
            'totalUnits' => (int) $live->sum(fn ($p) => $p->total_stock),
            'criticalCount' => $live->filter(fn ($p) => $p->total_stock > 0 && $p->total_stock < Product::LOW_STOCK)->count(),
            'soldOutCount' => $live->filter(fn ($p) => $p->total_stock === 0)->count(),
            'allocated' => (int) ProductVariant::whereHas('product', fn ($q) => $q->where('status', 'locked'))->sum('stock'),
            'capacity' => $capacity,
            'capacityPct' => min(100, (int) round($allUnits / $capacity * 100)),
            'allUnits' => $allUnits,
            'reasons' => self::REASONS,
            'movements' => StockMovement::with(['variant.product', 'user'])->latest()->limit(10)->get(),
        ]);
    }
 
    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:in,out'],
            'reason' => ['required', 'in:' . implode(',', array_keys(self::REASONS))],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);
 
        $type = $data['action'] === 'in' ? 'IN' : 'OUT';
        $changed = 0;
 
        try {
            DB::transaction(function () use ($data, $product, $type, &$changed) {
                $variants = $product->variants()->lockForUpdate()->get()->keyBy('id');
 
                foreach ($data['qty'] as $variantId => $qty) {
                    $qty = (int) $qty;
                    $variant = $variants->get((int) $variantId);
 
                    if ($qty < 1 || ! $variant) {
                        continue;
                    }
 
                    if ($type === 'OUT' && $qty > $variant->stock) {
                        throw ValidationException::withMessages([
                            'qty' => 'Stok ' . $variant->size . ' hanya ' . $variant->stock . ' pcs, tidak bisa dikurangi ' . $qty . '.',
                        ]);
                    }
 
                    if ($type === 'IN') {
                        $variant->increment('stock', $qty);
                    } else {
                        $variant->decrement('stock', $qty);
                    }
 
                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'user_id' => auth()->id(),
                        'type' => $type,
                        'quantity' => $qty,
                        'reason' => self::REASONS[$data['reason']],
                        'note' => $data['note'] ?? null,
                    ]);
 
                    $changed++;
                }
            });
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }
 
        if ($changed === 0) {
            return back()->with('error', 'Isi jumlah minimal pada satu ukuran.');
        }
 
        return back()->with('status', 'Stok ' . $product->name . ' berhasil diperbarui.');
    }
 
    /** Riwayat pergerakan stok seluruh varian milik satu produk. */
    public function history(Product $product): View
    {
        $product->load('variants');
 
        $movements = StockMovement::with(['variant', 'user'])
            ->whereIn('product_variant_id', $product->variants->pluck('id'))
            ->latest()
            ->paginate(15);
 
        return view('admin.stock.history', compact('product', 'movements'));
    }
 
    /** Ekspor CSV yang dapat dibuka di Excel. */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['SKU varian', 'Produk', 'Warna', 'Ukuran', 'Stok']);
 
            ProductVariant::with('product')->chunkById(200, function ($chunk) use ($out) {
                foreach ($chunk as $variant) {
                    fputcsv($out, [$variant->sku, $variant->product->name, $variant->color, $variant->size, $variant->stock]);
                }
            });
 
            fclose($out);
        }, 'stok-gudang-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
