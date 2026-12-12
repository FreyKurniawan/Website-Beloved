<?php

namespace App\Http\Resources\Shop;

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
            'can_be_cancelled' => $this->canBeCancelled(),
            'recipient' => [
                'name' => $this->recipient_name,
                'phone' => $this->recipient_phone,
                'address' => $this->shipping_address,
                'city' => $this->shipping_city,
                'courier_note' => $this->courier_note,
            ],
            'shipping' => [
                'courier' => $this->shipping_courier,
                'service' => $this->shipping_service,
                'tracking_number' => $this->tracking_number,
                'fee' => (int) $this->shipping_fee,
                'insurance_fee' => (int) $this->insurance_fee,
            ],
            'pricing' => [
                'subtotal' => (int) $this->subtotal,
                'voucher_code' => $this->voucher_code,
                'discount_amount' => (int) $this->discount_amount,
                'total' => (int) $this->total,
            ],
            'payment' => $this->whenLoaded('payment', fn () => [
                'method' => $this->payment->method,
                'channel' => $this->payment->channel,
                'reference' => $this->payment->reference,
                'amount' => (int) $this->payment->amount,
                'status' => $this->payment->status,
                'expires_at' => optional($this->payment->expires_at)->toIso8601String(),
                'paid_at' => optional($this->payment->paid_at)->toIso8601String(),
            ]),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'timestamps' => [
                'created_at' => optional($this->created_at)->toIso8601String(),
                'paid_at' => optional($this->paid_at)->toIso8601String(),
                'shipped_at' => optional($this->shipped_at)->toIso8601String(),
                'delivered_at' => optional($this->delivered_at)->toIso8601String(),
                'cancelled_at' => optional($this->cancelled_at)->toIso8601String(),
            ],
        ];
    }
}
