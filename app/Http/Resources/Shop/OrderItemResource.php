<?php

namespace App\Http\Resources\Shop;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'product_name' => $this->product_name,
            'sku' => $this->sku,
            'color' => $this->color,
            'size' => $this->size,
            'price' => (int) $this->price,
            'quantity' => (int) $this->quantity,
            'subtotal' => (int) $this->subtotal,
        ];
    }
}
