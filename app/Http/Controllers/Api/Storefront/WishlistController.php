<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\WishlistItemResource;
use App\Models\WishlistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class WishlistController extends Controller
{
    private const WITH = ['product.images', 'product.variants', 'product.category'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $items = $request->user()->wishlistItems()->with(self::WITH)->latest()->paginate(12);

        return WishlistItemResource::collection($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'preferred_size' => ['nullable', 'string', 'max:5'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        $item = WishlistItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $data['product_id'],
        ]);
        $created = ! $item->exists;
        $item->fill(Arr::only($data, ['preferred_size', 'note']))->save();

        return (new WishlistItemResource($item->load(self::WITH)))
            ->response()
            ->setStatusCode($created ? 201 : 200);
    }

    public function show(Request $request, int $wishlist): WishlistItemResource
    {
        return new WishlistItemResource($this->mine($request, $wishlist));
    }

    public function update(Request $request, int $wishlist): WishlistItemResource
    {
        $item = $this->mine($request, $wishlist);

        $item->update($request->validate([
            'preferred_size' => ['sometimes', 'nullable', 'string', 'max:5'],
            'note' => ['sometimes', 'nullable', 'string', 'max:150'],
        ]));

        return new WishlistItemResource($item->refresh()->load(self::WITH));
    }

    public function destroy(Request $request, int $wishlist): Response
    {
        $this->mine($request, $wishlist)->delete();

        return response()->noContent();
    }

    private function mine(Request $request, int $id): WishlistItem
    {
        return $request->user()->wishlistItems()->with(self::WITH)->findOrFail($id);
    }
}
