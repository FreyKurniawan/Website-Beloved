<?php

namespace App\Http\Resources\Storefront;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category?->name,
            'description' => $this->description,
            'price' => (int) $this->price,
            'discount_percent' => (int) $this->discount_percent,
            'final_price' => $this->final_price,
            'status' => $this->status,
            'total_stock' => $this->total_stock,
            'cover_url' => $this->cover_url,
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'color' => $variant->color,
                'size' => $variant->size,
                'stock' => $variant->stock,
            ])),
        ];
    }
}
