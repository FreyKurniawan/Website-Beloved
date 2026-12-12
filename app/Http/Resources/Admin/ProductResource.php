<?php

namespace App\Http\Resources\Admin;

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
            'material' => $this->material,
            'gsm' => $this->gsm,
            'price' => (int) $this->price,
            'cost_price' => (int) $this->cost_price,
            'discount_percent' => (int) $this->discount_percent,
            'final_price' => $this->final_price,
            'status' => $this->status,
            'total_stock' => $this->total_stock,
            'stock_status' => $this->stock_status,
            'cover_url' => $this->cover_url,
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'color' => $variant->color,
                'size' => $variant->size,
                'sku' => $variant->sku,
                'stock' => $variant->stock,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
