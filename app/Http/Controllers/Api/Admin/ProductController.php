<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\Admin\ProductResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\ProductService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const EXCEPT = ['color', 'stock', 'images', 'intent', 'captions'];

    public function __construct(private ProductService $products)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:draft,live,locked,archived'],
            'category' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $query = Product::with(['category', 'variants'])->search($filters['q'] ?? null);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $filters['category']));
        }

        return ProductResource::collection(
            $query->orderBy('id')->paginate($filters['per_page'] ?? 10)->withQueryString()
        );
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $sizes = collect($request->input('stock', []))->filter(fn ($v) => $v !== null && $v !== '');

        if ($sizes->isEmpty()) {
            throw ValidationException::withMessages(['stock' => 'Isi stok awal minimal pada satu ukuran.']);
        }

        $data = $request->safe()->except(self::EXCEPT);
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

            return $product;
        });

        return (new ProductResource($product->load(['category', 'variants'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'variants']));
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->safe()->except(self::EXCEPT));

        return new ProductResource($product->refresh()->load(['category', 'variants']));
    }

    public function destroy(Product $product): Response|JsonResponse
    {
        try {
            $this->products->delete($product);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->noContent();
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
