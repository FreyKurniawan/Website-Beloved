<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['in:' . implode(',', self::SIZES)],
            'sort' => ['nullable', 'in:terbaru,termurah,termahal,nama,nama_desc'],
        ]);

        $query = Product::query()
            ->live()
            ->with(['images', 'variants', 'category'])
            ->search($filters['q'] ?? null);

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn($c) => $c->where('slug', $filters['category']));
        }

        if (isset($filters['min_price'])) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (! empty($filters['sizes'])) {
            $query->whereHas('variants', function ($v) use ($filters) {
                $v->whereIn('size', $filters['sizes'])->where('stock', '>', 0);
            });
        }

        match ($filters['sort'] ?? 'terbaru') {
            'termurah' => $query->orderBy('price'),
            'termahal' => $query->orderByDesc('price'),
            'nama' => $query->orderBy('name'),
            'nama_desc' => $query->orderByDesc('name'),
            default => $query->orderBy('id'),
        };

        $products = $query->paginate(6)->withQueryString();

        $categories = Category::withCount(['products' => fn($q) => $q->live()])->orderBy('name')->get();

        return view('storefront.catalog', [
            'products' => $products,
            'categories' => $categories,
            'sizes' => self::SIZES,
            'filters' => $filters,
            'totalLive' => Product::live()->count(),
        ]);
    }
}
