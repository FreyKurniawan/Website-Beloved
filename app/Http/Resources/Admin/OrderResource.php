<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'recipient_name' => $this->recipient_name,
            'shipping_city' => $this->shipping_city,
            'payment_method' => $this->payment_method,
            'subtotal' => (int) $this->subtotal,
            'shipping_fee' => (int) $this->shipping_fee,
            'discount_amount' => (int) $this->discount_amount,
            'total' => (int) $this->total,
            'tracking_number' => $this->tracking_number,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'sku' => $item->sku,
                'color' => $item->color,
                'size' => $item->size,
                'price' => (int) $item->price,
                'quantity' => (int) $item->quantity,
                'subtotal' => (int) $item->subtotal,
            ])),
        ];
    }
}
