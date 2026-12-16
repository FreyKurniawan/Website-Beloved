<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StorefrontCrudApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function customer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function product(string $slug = 'long-sleeve-all-citizen-beloved-black-boxy-fit'): Product
    {
        return Product::where('slug', $slug)->firstOrFail();
    }

    public function test_api_katalog_publik_tanpa_token(): void
    {
        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'slug', 'name', 'price', 'final_price']], 'links', 'meta']);
    }

    public function test_api_katalog_dapat_dicari(): void
    {
        $this->getJson('/api/products?q=Citizen')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'long-sleeve-all-citizen-beloved-white-regular'])
            ->assertJsonMissing(['slug' => 't-shirt-beloved-love-boxy-fit']);
    }

    public function test_api_detail_produk_dan_draft_tidak_terbuka(): void
    {
        $this->getJson('/api/products/t-shirt-beloved-love-boxy-fit')
            ->assertOk()
            ->assertJsonPath('data.slug', 't-shirt-beloved-love-boxy-fit');

        $this->product('t-shirt-beloved-love-boxy-fit')->update(['status' => 'draft']);

        $this->getJson('/api/products/t-shirt-beloved-love-boxy-fit')->assertNotFound();
    }

    public function test_wishlist_web_create_update_delete(): void
    {
        $user = $this->customer();
        $product = $this->product();

        $this->actingAs($user)->post(route('wishlist.store'), [
            'product_id' => $product->id, 'preferred_size' => 'L', 'note' => 'Tunggu diskon',
        ])->assertSessionHas('status');

        $item = WishlistItem::where('user_id', $user->id)->where('product_id', $product->id)->firstOrFail();
        $this->assertSame('L', $item->preferred_size);

        $this->actingAs($user)->put(route('wishlist.update', $item), ['preferred_size' => 'XL', 'note' => 'Sudah diskon'])
            ->assertSessionHas('status');
        $this->assertSame('Sudah diskon', $item->refresh()->note);

        $this->actingAs($user)->get(route('wishlist.index'))->assertOk()->assertSee('Sudah diskon');

        $this->actingAs($user)->delete(route('wishlist.destroy', $item))->assertSessionHas('status');
        $this->assertModelMissing($item);
    }

    public function test_wishlist_web_tidak_bisa_diubah_orang_lain(): void
    {
        $owner = $this->customer();
        $item = WishlistItem::create(['user_id' => $owner->id, 'product_id' => $this->product()->id]);

        $this->actingAs($this->customer())->put(route('wishlist.update', $item), ['note' => 'x'])->assertForbidden();
        $this->actingAs($this->customer())->delete(route('wishlist.destroy', $item))->assertForbidden();
    }

    public function test_api_wishlist_crud_lengkap(): void
    {
        Sanctum::actingAs($this->customer());
        $product = $this->product();

        $id = $this->postJson('/api/wishlist', ['product_id' => $product->id, 'preferred_size' => 'L'])
            ->assertCreated()
            ->assertJsonPath('data.preferred_size', 'L')
            ->json('data.id');

        $this->postJson('/api/wishlist', ['product_id' => $product->id, 'note' => 'Ulang'])
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->getJson('/api/wishlist')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/wishlist/{$id}")->assertOk()->assertJsonPath('data.note', 'Ulang');

        $this->putJson("/api/wishlist/{$id}", ['note' => 'Beli minggu depan'])
            ->assertOk()
            ->assertJsonPath('data.note', 'Beli minggu depan');

        $this->deleteJson("/api/wishlist/{$id}")->assertNoContent();
        $this->getJson("/api/wishlist/{$id}")->assertNotFound();
    }

    public function test_api_wishlist_memerlukan_token_dan_validasi(): void
    {
        $this->getJson('/api/wishlist')->assertUnauthorized();

        Sanctum::actingAs($this->customer());
        $this->postJson('/api/wishlist', [])->assertStatus(422)->assertJsonValidationErrors('product_id');
    }

    public function test_api_wishlist_milik_orang_lain_tidak_terlihat(): void
    {
        $item = WishlistItem::create(['user_id' => $this->customer()->id, 'product_id' => $this->product()->id]);

        Sanctum::actingAs($this->customer());

        $this->getJson("/api/wishlist/{$item->id}")->assertNotFound();
        $this->deleteJson("/api/wishlist/{$item->id}")->assertNotFound();
    }
}
