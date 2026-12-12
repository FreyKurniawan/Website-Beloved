<?php

namespace Tests\Feature\Shop;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingService;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createVariantWithStock(int $stock = 10, int $price = 150000): ProductVariant
    {
        $category = Category::create([
            'name' => 'Streetwear',
            'slug' => 'streetwear-' . uniqid(),
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Oversized Tee',
            'slug' => 'oversized-tee-' . uniqid(),
            'sku' => 'SKU-' . strtoupper(uniqid()),
            'price' => $price,
            'cost_price' => 80000,
            'discount_percent' => 0,
            'status' => 'live',
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'color' => 'Hitam',
            'size' => 'L',
            'sku' => 'VAR-' . strtoupper(uniqid()),
            'stock' => $stock,
        ]);
    }

    public function test_cart_voucher_checkout_and_payment_flow(): void
    {
        $user = User::factory()->create(['tier' => 1]);
        $variant = $this->createVariantWithStock(stock: 8, price: 200000);

        $shipping = ShippingService::create([
            'code' => 'JNE-REG',
            'courier' => 'JNE',
            'service' => 'REG',
            'eta_label' => '2-3 Hari',
            'fee' => 15000,
            'is_free_eligible' => false,
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'HEMAT10',
            'description' => 'Diskon 10%',
            'discount_percent' => 10,
            'min_subtotal' => 100000,
            'min_tier' => 1,
            'is_active' => true,
        ]);

        $address = Address::create([
            'user_id' => $user->id,
            'label' => 'Rumah',
            'recipient_name' => 'Dhea',
            'phone' => '081234567890',
            'address_line' => 'Jl. Merdeka No. 10',
            'city' => 'Purwokerto',
            'postal_code' => '53111',
            'is_primary' => true,
        ]);

        $this->actingAs($user)
            ->post(route('cart.add'), [
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('cart.voucher.apply'), [
                'code' => 'HEMAT10',
            ])
            ->assertRedirect();

        $checkoutResponse = $this->actingAs($user)
            ->post(route('checkout.store'), [
                'address_id' => $address->id,
                'shipping_service_id' => $shipping->id,
                'payment_method' => 'qris',
            ]);

        $order = Order::first();
        $this->assertNotNull($order);

        $checkoutResponse->assertRedirect(route('orders.show', $order));

        $this->assertEquals(400000, $order->subtotal);
        $this->assertEquals(40000, $order->discount_amount);
        $this->assertEquals(15000, $order->shipping_fee);
        $this->assertEquals(375000, $order->total);
        $this->assertEquals(6, $variant->fresh()->stock);

        $this->actingAs($user)
            ->post(route('payments.confirm', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertEquals('processing', $order->fresh()->status);
        $this->assertEquals('paid', $order->fresh()->payment->status);
    }

    public function test_cancel_order_restores_stock(): void
    {
        $user = User::factory()->create(['tier' => 1]);
        $variant = $this->createVariantWithStock(stock: 5, price: 100000);

        $shipping = ShippingService::create([
            'code' => 'SICEPAT-BEST',
            'courier' => 'SiCepat',
            'service' => 'BEST',
            'eta_label' => '1-2 Hari',
            'fee' => 10000,
            'is_free_eligible' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user)->post(route('checkout.store'), [
            'recipient_name' => 'Dhea',
            'recipient_phone' => '081234567890',
            'shipping_address' => 'Jl. Kalibakal No. 5',
            'shipping_city' => 'Purwokerto',
            'shipping_service_id' => $shipping->id,
            'payment_method' => 'va',
        ]);

        $order = Order::firstOrFail();
        $this->assertEquals(3, $variant->fresh()->stock);

        $this->actingAs($user)
            ->post(route('orders.cancel', $order), [
                'cancel_reason' => 'Salah pilih ukuran',
            ])
            ->assertRedirect(route('orders.show', $order));

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(5, $variant->fresh()->stock);
    }

    public function test_review_and_exchange_after_delivery(): void
    {
        $user = User::factory()->create(['tier' => 1]);
        $variant = $this->createVariantWithStock(stock: 5, price: 120000);

        $shipping = ShippingService::create([
            'code' => 'JNT-EZ',
            'courier' => 'J&T',
            'service' => 'EZ',
            'eta_label' => '2-3 Hari',
            'fee' => 12000,
            'is_free_eligible' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('cart.add'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user)->post(route('checkout.store'), [
            'recipient_name' => 'Dhea',
            'recipient_phone' => '081234567890',
            'shipping_address' => 'Jl. Sudirman No. 1',
            'shipping_city' => 'Purwokerto',
            'shipping_service_id' => $shipping->id,
            'payment_method' => 'qris',
        ]);

        $order = Order::with('items')->firstOrFail();
        $orderItem = $order->items->first();

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('reviews.store'), [
                'order_item_id' => $orderItem->id,
                'rating' => 5,
                'fit' => 'true',
                'highlights' => ['Bahan tebal & nyaman'],
                'body' => 'Kaosnya nyaman dipakai sehari-hari.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'order_item_id' => $orderItem->id,
            'user_id' => $user->id,
            'rating' => 5,
        ]);

        $this->actingAs($user)
            ->post(route('exchanges.store'), [
                'order_item_id' => $orderItem->id,
                'desired_size' => 'XL',
                'reason' => 'Ingin sedikit lebih longgar',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('exchange_requests', [
            'order_item_id' => $orderItem->id,
            'user_id' => $user->id,
            'desired_size' => 'XL',
            'status' => 'pending',
        ]);
    }
}
