<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_halaman_publik_dapat_dibuka(): void
    {
        foreach (['/', '/rilis-terbaru', '/katalog', '/arsip', '/galeri-gaya'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_katalog_dapat_dicari(): void
    {
        $this->get('/katalog?q=Hoodie')
            ->assertOk()
            ->assertSee('Oversized Acid Wash Hoodie')
            ->assertDontSee('Boxy Heavyweight Tee');
    }

    public function test_katalog_dapat_difilter_kategori(): void
    {
        $this->get('/katalog?category=aksesoris')
            ->assertOk()
            ->assertSee('Raw Edge Beanie')
            ->assertDontSee('Tactical Wide Cargo Pants');
    }

    public function test_detail_produk_menampilkan_harga_diskon(): void
    {
        $this->get('/produk/oversized-acid-wash-hoodie')
            ->assertOk()
            ->assertSee('551.200');
    }

    public function test_produk_draft_mengembalikan_404(): void
    {
        Product::where('slug', 'boxy-heavyweight-tee')->update(['status' => 'draft']);

        $this->get('/produk/boxy-heavyweight-tee')->assertNotFound();
    }

    public function test_reservasi_slot_membutuhkan_login(): void
    {
        $this->post('/rilis-terbaru/capsule-05-cyber-archive/reservasi')
            ->assertRedirect(route('login'));
    }

    public function test_pelanggan_dapat_reservasi_slot(): void
    {
        $frey = User::where('email', 'frey@beloved.test')->first();

        $this->actingAs($frey)
            ->post('/rilis-terbaru/capsule-05-cyber-archive/reservasi')
            ->assertSessionHas('status');

        $this->assertDatabaseCount('drop_reservations', 1);
    }

    public function test_wishlist_membutuhkan_login(): void
    {
        $this->get('/wishlist')->assertRedirect(route('login'));
    }

    public function test_toggle_wishlist_menyimpan_lalu_menghapus(): void
    {
        $frey = User::where('email', 'frey@beloved.test')->first();
        $product = Product::where('slug', 'boxy-heavyweight-tee')->firstOrFail();

        $this->actingAs($frey)->post("/wishlist/{$product->slug}")->assertSessionHas('status');
        $this->assertDatabaseHas('wishlist_items', ['user_id' => $frey->id, 'product_id' => $product->id]);

        $this->actingAs($frey)->get('/wishlist')->assertOk()->assertSee('Boxy Heavyweight Tee');

        $this->actingAs($frey)->post("/wishlist/{$product->slug}");
        $this->assertDatabaseMissing('wishlist_items', ['user_id' => $frey->id, 'product_id' => $product->id]);
    }

    public function test_rekomendasi_ukuran_memakai_ukuran_favorit(): void
    {
        $frey = User::where('email', 'frey@beloved.test')->first();
        $frey->update(['favorite_size' => 'XL']);

        $this->actingAs($frey)->get('/produk/oversized-acid-wash-hoodie')
            ->assertOk()
            ->assertSee('<strong>XL</strong>', false);
    }
}
