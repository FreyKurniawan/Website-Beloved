<?php

namespace App\Http\Controllers\Admin;


use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Drop;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\ProductService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;



class ProductController extends Controller
{
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'ONE'];
        public const PHOTO_SLOTS = [
        'foto_utama'    => ['caption' => 'Utama',    'order' => 0],
        'foto_belakang' => ['caption' => 'Belakang', 'order' => 1],
        'foto_depan'    => ['caption' => 'Depan',    'order' => 2],
        'foto_detail'   => ['caption' => 'Detail',   'order' => 3],
    ];

    public const STOCK_SQL = '(select coalesce(sum(stock), 0) from product_variants where product_variants.product_id = products.id)';

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'drop' => ['nullable', 'string', 'max:100'],
            'stock' => ['nullable', 'in:aman,kritis,habis'],
            'status' => ['nullable', 'in:draft,live,locked,archived'],
        ]);

        $query = Product::with(['variants', 'images', 'drop', 'category'])->search($filters['q'] ?? null);

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn($c) => $c->where('slug', $filters['category']));
        }

        if (! empty($filters['drop'])) {
            $query->whereHas('drop', fn($d) => $d->where('slug', $filters['drop']));
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $sql = self::STOCK_SQL;

        match ($filters['stock'] ?? null) {
            'habis' => $query->whereRaw("$sql = 0"),
            'kritis' => $query->whereRaw("$sql > 0 and $sql < ?", [Product::LOW_STOCK]),
            'aman' => $query->whereRaw("$sql >= ?", [Product::LOW_STOCK]),
            default => null,
        };

        $liveProducts = Product::live()->with('variants')->get();

        return view('admin.products.index', [
            'products' => $query->orderBy('id')->paginate(8)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
            'drops' => Drop::orderBy('name')->get(),
            'filters' => $filters,
            'activeCount' => $liveProducts->count(),
            'inventory' => (int) ProductVariant::sum('stock'),
            'criticalCount' => $liveProducts->filter(fn($p) => $p->total_stock < Product::LOW_STOCK)->count(),
            'weekSales' => (int) \App\Models\Order::whereIn('status', ReportController::REVENUE_STATUSES)
                ->where('created_at', '>=', now()->subDays(7))->sum('total'),
            'nextDrop' => Drop::status('upcoming')->orderBy('release_at')->first(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'status' => 'draft',
            'discount_percent' => 0,
            'price' => 0,
            'cost_price' => 0,
        ])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $sizes = collect($request->input('stock', []))->filter(fn($v) => $v !== null && $v !== '');

        if ($sizes->isEmpty()) {
            return back()->withInput()->withErrors(['stock' => 'Isi stok awal minimal pada satu ukuran.']);
        }

        $data = $request->safe()->except(['color', 'stock', 'images', 'intent', 'captions', ...ProductRequest::PHOTO_FIELDS]);
        $data['status'] = $request->input('intent') === 'publish' ? 'live' : ($data['status'] ?? 'draft');

        $product = DB::transaction(function () use ($request, $data, $sizes) {
            $product = Product::create($data + ['slug' => $this->uniqueSlug($data['name'])]);

            foreach ($sizes as $size => $stock) {
                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'color' => $request->input('color'),
                    'size' => (string) $size,
                    'sku' => $product->sku . '-' . $size,
                    'stock' => (int) $stock,
                ]);

                if ((int) $stock > 0) {
                    StockMovement::create([
                        'product_variant_id' => $variant->id,
                        'user_id' => $request->user()->id,
                        'type' => 'IN',
                        'quantity' => (int) $stock,
                        'reason' => 'Stok awal',
                    ]);
                }
            }

            $this->storeImages($request, $product);

            return $product;
        });

        return redirect()->route('admin.products.index')->with('status', 'Produk ' . $product->name . ' berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'variants']);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->safe()->except(['color', 'stock', 'images', 'intent', 'captions', ...ProductRequest::PHOTO_FIELDS]));

        $this->storeImages($request, $product);

        return redirect()->route('admin.products.index')->with('status', 'Produk ' . $product->name . ' diperbarui.');
    }

    public function destroy(Product $product, ProductService $products): RedirectResponse
    {
        try {
            $products->delete($product);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk ' . $product->name . ' dihapus.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('status', 'Foto dihapus.');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'drops' => Drop::orderBy('name')->get(),
            'sizes' => self::SIZES,
        ];
    }

        private function storeImages(Request $request, Product $product): void
    {
        // 4 slot posisi: satu foto per posisi. Kalau posisinya sudah ada, fotonya diganti.
        foreach (self::PHOTO_SLOTS as $field => $slot) {
            $file = $request->file($field);

            if (! $file) {
                continue;
            }

            $path = $file->store('products', 'public');
            $existing = $product->images()->where('caption', $slot['caption'])->first();

            if ($existing) {
                Storage::disk('public')->delete($existing->path);
                $existing->update(['path' => $path, 'sort_order' => $slot['order']]);
            } else {
                ProductImage::create([
                    'product_id' => $product->id,
                    'path' => $path,
                    'caption' => $slot['caption'],
                    'sort_order' => $slot['order'],
                ]);
            }
        }

        // Foto tambahan: selalu ditambahkan setelah 4 slot utama.
        $order = max(3, (int) ($product->images()->max('sort_order') ?? 3));
        $number = $product->images()->where('caption', 'like', 'Tambahan%')->count();

        foreach ($request->file('foto_tambahan', []) as $file) {
            ProductImage::create([
                'product_id' => $product->id,
                'path' => $file->store('products', 'public'),
                'caption' => 'Tambahan ' . ++$number,
                'sort_order' => ++$order,
            ]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . ++$i;
        }

        return $slug;
    }
}
