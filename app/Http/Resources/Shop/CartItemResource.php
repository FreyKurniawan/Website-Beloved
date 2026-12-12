<?php

namespace App\Http\Resources\Shop;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $line = is_array($this->resource) ? $this->resource : (array) $this->resource;
        $variant = $line['variant'] ?? null;
        $product = $line['product'] ?? null;

        return [
            'variant_id' => (int) ($line['variant_id'] ?? $variant?->id ?? 0),
            'product_id' => (int) ($product?->id ?? 0),
            'product_name' => (string) ($product?->name ?? ''),
            'product_slug' => (string) ($product?->slug ?? ''),
            'sku' => (string) ($variant?->sku ?? ''),
            'color' => (string) ($variant?->color ?? ''),
            'size' => (string) ($variant?->size ?? ''),
            'quantity' => (int) ($line['quantity'] ?? 0),
            'unit_price' => (int) ($line['unit_price'] ?? 0),
            'line_subtotal' => (int) ($line['line_subtotal'] ?? 0),
            'is_selected' => (bool) ($line['is_selected'] ?? true),
            'stock_available' => (int) ($variant?->stock ?? 0),
            'has_issue' => (bool) ($line['has_issue'] ?? false),
        ];
    }
}
