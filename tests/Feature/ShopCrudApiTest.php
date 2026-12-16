<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopCrudApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function frey(): User
    {
        return User::where('email', 'frey@beloved.test')->firstOrFail();
    }

    private function variant(string $slug, string $size): ProductVariant
    {
        return ProductVariant::whereHas('product', fn($q) => $q->where('slug', $slug))
            ->where('size', $size)
            ->firstOrFail();
    }

    private function orderWithStatus(string $status): Order
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');

        $this->actingAs($this->frey())
            ->withSession(['cart' => [$variant->id => 1]])
            ->post('/checkout', [
                'recipient_name' => 'Frey Kurniawan',
                'recipient_phone' => '+6281298421092',
                'shipping_address' => 'Senopati Residence, Kebayoran Baru',
                'shipping_city' => 'Jakarta Selatan',
                'shipping_code' => 'REG',
                'payment_method' => 'cod',
            ]);

        $order = Order::latest('id')->firstOrFail();

        if ($status !== 'qc') {
            app(OrderService::class)->changeStatus($order, $status, null, null);
        }

        return $order->fresh();
    }

    private function review(OrderItem $item, array $override = []): Review
    {
        return Review::create(array_merge([
            'product_id' => $item->product_id,
            'user_id' => $this->frey()->id,
            'order_item_id' => $item->id,
            'rating' => 5,
            'fit' => 'true',
            'highlights' => ['Jahitan rapi'],
            'body' => 'Bahan tebal dan jahitannya rapi sekali.',
            'size_bought' => $item->size,
        ], $override));
    }

    public function test_ulasan_dapat_diubah_lewat_web(): void
    {
        $item = $this->orderWithStatus('delivered')->items()->firstOrFail();
        $review = $this->review($item);

        $this->actingAs($this->frey())->get('/ulasan-saya')->assertOk()->assertSee('Bahan tebal dan jahitannya rapi sekali.');

        $this->actingAs($this->frey())->put(route('reviews.update', $review), [
            'rating' => 4,
            'fit' => 'large',
            'highlights' => ['Sesuai foto'],
            'body' => 'Ukuran agak besar tetapi bahan bagus.',
        ])->assertRedirect(route('reviews.index'));

        $review->refresh();
        $this->assertSame(4, $review->rating);
        $this->assertSame('large', $review->fit);
        $this->assertSame('Ukuran agak besar tetapi bahan bagus.', $review->body);
    }

    public function test_ulasan_dapat_dihapus_lalu_diulas_lagi(): void
    {
        $item = $this->orderWithStatus('delivered')->items()->firstOrFail();
        $review = $this->review($item);

        $this->actingAs($this->frey())->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('reviews.index'));

        $this->assertModelMissing($review);
        $this->assertSame(0, Review::where('order_item_id', $item->id)->count());

        $this->actingAs($this->frey())->get("/ulasan/{$item->id}")->assertOk();
    }

    public function test_ulasan_milik_orang_lain_tidak_bisa_diubah_atau_dihapus(): void
    {
        $item = $this->orderWithStatus('delivered')->items()->firstOrFail();
        $review = $this->review($item);
        /** @var \App\Models\User $intruder */
        $intruder = User::factory()->create(['role' => 'customer']);

        $this->actingAs($intruder)->get(route('reviews.edit', $review))->assertForbidden();
        $this->actingAs($intruder)->put(route('reviews.update', $review), [
            'rating' => 1,
            'body' => 'Ulasan yang tidak boleh tersimpan.',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('reviews.destroy', $review))->assertForbidden();
    }

    public function test_api_ulasan_crud_lengkap(): void
    {
        $item = $this->orderWithStatus('delivered')->items()->firstOrFail();
        Sanctum::actingAs($this->frey());

        $id = $this->postJson('/api/reviews', [
            'order_item_id' => $item->id,
            'rating' => 5,
            'fit' => 'true',
            'highlights' => ['Jahitan rapi'],
            'body' => 'Bahan tebal dan jahitannya rapi sekali.',
        ])->assertCreated()->assertJsonPath('data.rating', 5)->json('data.id');

        $this->postJson('/api/reviews', [
            'order_item_id' => $item->id,
            'rating' => 5,
            'body' => 'Ulasan kedua untuk item yang sama.',
        ])->assertStatus(422)->assertJsonValidationErrors('order_item_id');

        $this->getJson("/api/reviews/{$id}")->assertOk()->assertJsonPath('data.fit_label', 'Pas di badan');
        $this->getJson('/api/reviews')->assertOk()->assertJsonFragment(['id' => $id]);

        $this->putJson("/api/reviews/{$id}", ['rating' => 3, 'body' => 'Setelah dicuci warnanya sedikit pudar.'])
            ->assertOk()
            ->assertJsonPath('data.rating', 3);

        $this->deleteJson("/api/reviews/{$id}")->assertNoContent();
        $this->getJson("/api/reviews/{$id}")->assertNotFound();
    }

    public function test_api_ulasan_ditolak_sebelum_pesanan_diterima_atau_bukan_pemilik(): void
    {
        $shipped = $this->orderWithStatus('shipped')->items()->firstOrFail();

        Sanctum::actingAs($this->frey());
        $this->postJson('/api/reviews', [
            'order_item_id' => $shipped->id,
            'rating' => 5,
            'body' => 'Belum boleh diulas karena belum sampai.',
        ])->assertStatus(422);

        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));
        $this->postJson('/api/reviews', [
            'order_item_id' => $shipped->id,
            'rating' => 5,
            'body' => 'Bukan pesanan milik saya sendiri.',
        ])->assertForbidden();
    }

    public function test_api_pesanan_hanya_milik_pemilik_token(): void
    {
        $order = $this->orderWithStatus('shipped');

        Sanctum::actingAs($this->frey());
        $this->getJson('/api/orders')->assertOk()->assertJsonFragment(['order_number' => $order->order_number]);
        $this->getJson("/api/orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.status', 'shipped')
            ->assertJsonCount(1, 'data.items');

        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));
        $this->getJson("/api/orders/{$order->order_number}")->assertForbidden();
    }

    public function test_api_ulasan_dan_pesanan_memerlukan_token(): void
    {
        $this->getJson('/api/reviews')->assertUnauthorized();
        $this->getJson('/api/orders')->assertUnauthorized();
    }
}
