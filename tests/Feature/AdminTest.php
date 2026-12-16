<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExchangeRequest;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingService;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@beloved.test')->firstOrFail();
    }

    public function test_semua_halaman_admin_dapat_dibuka(): void
    {
        $urls = [
            '/admin',
            '/admin/produk',
            '/admin/produk/baru',
            '/admin/stok',
            '/admin/laporan',
            '/admin/laporan?bulan=12',
            '/admin/pesanan',
            '/admin/pelanggan',
            '/admin/pengaturan',
            '/admin/akun',
        ];

        foreach ($urls as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
    }

    public function test_pelanggan_tidak_boleh_membuka_halaman_admin(): void
    {
        $frey = User::where('email', 'frey@beloved.test')->firstOrFail();

        $this->actingAs($frey)->get('/admin/produk')->assertForbidden();
    }

    public function test_tambah_produk_membuat_varian_dan_stok_awal(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', [
            'name' => 'Produk Uji',
            'sku' => 'BLVD-TST-01',
            'category_id' => Category::first()->id,
            'price' => 500000,
            'cost_price' => 200000,
            'discount_percent' => 0,
            'status' => 'draft',
            'color' => 'Hitam',
            'stock' => ['S' => 5, 'M' => 10, 'L' => ''],
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'BLVD-TST-01')->firstOrFail();

        $this->assertSame(2, $product->variants()->count());
        $this->assertSame(2, StockMovement::whereIn('product_variant_id', $product->variants()->pluck('id'))
            ->where('reason', 'Stok awal')
            ->count());
    }

    public function test_sku_harus_unik(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', [
            'name' => 'Duplikat',
            'sku' => 'BLVD-HD-04-ACD',
            'category_id' => Category::first()->id,
            'price' => 1,
            'cost_price' => 1,
            'discount_percent' => 0,
            'status' => 'draft',
            'color' => 'Hitam',
            'stock' => ['S' => 1],
        ])->assertSessionHasErrors('sku');
    }

    public function test_penyesuaian_stok_tidak_boleh_melebihi_stok_dan_tercatat(): void
    {
        $product = Product::where('slug', 'long-sleeve-all-citizen-beloved-white-regular')->firstOrFail();
        $variant = $product->variants()->where('size', 'M')->firstOrFail(); // stok awal 2

        $this->actingAs($this->admin())->post("/admin/stok/{$product->slug}", [
            'action' => 'out',
            'reason' => 'rusak',
            'qty' => [$variant->id => 5],
        ])->assertSessionHas('error');

        $this->assertSame(2, $variant->fresh()->stock);

        $this->actingAs($this->admin())->post("/admin/stok/{$product->slug}", [
            'action' => 'in',
            'reason' => 'restock',
            'qty' => [$variant->id => 3],
        ])->assertSessionHas('status');

        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $variant->id,
            'type' => 'IN',
            'quantity' => 3,
        ]);
    }

    public function test_status_dikirim_membutuhkan_nomor_resi(): void
    {
        $order = Order::where('status', 'packed')->firstOrFail();

        $this->actingAs($this->admin())
            ->patch("/admin/pesanan/{$order->order_number}/status", ['status' => 'shipped'])
            ->assertSessionHasErrors('tracking_number');

        $this->actingAs($this->admin())
            ->patch("/admin/pesanan/{$order->order_number}/status", ['status' => 'shipped', 'tracking_number' => 'JNT12345678'])
            ->assertSessionHas('status');

        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame('JNT12345678', $order->fresh()->tracking_number);
    }

    public function test_transisi_status_yang_tidak_valid_ditolak(): void
    {
        $order = Order::where('status', 'paid')->firstOrFail();

        $this->actingAs($this->admin())
            ->patch("/admin/pesanan/{$order->order_number}/status", ['status' => 'delivered'])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_dapat_mengubah_tier_pelanggan(): void
    {
        $nadia = User::where('email', 'nadia@beloved.test')->firstOrFail();

        $this->actingAs($this->admin())
            ->patch("/admin/pelanggan/{$nadia->id}/tier", ['tier' => 3])
            ->assertSessionHas('status');

        $this->assertSame(3, (int) $nadia->fresh()->tier);
    }

    public function test_pengaturan_tersimpan_dan_minimal_satu_layanan_aktif(): void
    {
        $services = ShippingService::all()->mapWithKeys(fn($s) => [$s->id => ['fee' => $s->fee, 'is_active' => 1]])->all();

        $payload = [
            'brand_name' => 'BELOVED UJI',
            'contact_email' => 'uji@beloved.id',
            'warehouse_address' => 'Jakarta',
            'warehouse_capacity' => 2500,
            'free_shipping_min' => 1500000,
            'insurance_fee' => 5000,
            'qris_expiry_minutes' => 20,
            'services' => $services,
        ];

        $this->actingAs($this->admin())->put('/admin/pengaturan', $payload)->assertSessionHas('status');
        $this->assertSame('BELOVED UJI', StoreSetting::get('brand_name'));

        $payload['services'] = collect($services)->map(fn($s) => ['fee' => $s['fee']])->all();
        $this->actingAs($this->admin())->put('/admin/pengaturan', $payload)->assertSessionHas('error');
    }

    public function test_riwayat_stok_produk_dapat_dibuka(): void
    {
        $product = Product::where('slug', 'long-sleeve-all-citizen-beloved-white-regular')->firstOrFail();

        $this->actingAs($this->admin())->get("/admin/stok/{$product->slug}/riwayat")
            ->assertOk()
            ->assertSee('Stok awal');
    }

    public function test_tombol_terbitkan_membuat_produk_aktif_dan_draf_membuat_draf(): void
    {
        $base = [
            'name' => 'Produk Terbit',
            'sku' => 'BLVD-PUB-01',
            'category_id' => Category::first()->id,
            'price' => 300000,
            'cost_price' => 100000,
            'discount_percent' => 0,
            'color' => 'Hitam',
            'stock' => ['M' => 5],
        ];

        $this->actingAs($this->admin())->post('/admin/produk', $base + ['intent' => 'publish']);
        $this->assertSame('live', Product::where('sku', 'BLVD-PUB-01')->value('status'));

        $this->actingAs($this->admin())->post('/admin/produk', array_merge($base, [
            'name' => 'Produk Draf',
            'sku' => 'BLVD-DRF-01',
            'intent' => 'draft',
        ]));
        $this->assertSame('draft', Product::where('sku', 'BLVD-DRF-01')->value('status'));
    }

    public function test_admin_dapat_menyetujui_pengajuan_tukar_size(): void
    {
        $order = Order::where('status', 'delivered')->firstOrFail();
        $item = $order->items()->firstOrFail();

        $exchange = ExchangeRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $order->user_id,
            'desired_size' => 'L',
            'reason' => 'Terlalu kecil',
        ]);

        $this->actingAs($this->admin())->get("/admin/pesanan/{$order->order_number}")
            ->assertOk()
            ->assertSee('Pengajuan tukar size');

        $this->actingAs($this->admin())->patch("/admin/tukar-size/{$exchange->id}", [
            'status' => 'approved',
            'admin_note' => 'Silakan kirim barang lama.',
        ])->assertSessionHas('status');

        $this->assertSame('approved', $exchange->fresh()->status);
    }

    public function test_pesan_bahan_mencatat_waktu_pemesanan(): void
    {
        $material = Material::where('priority', 'tinggi')->firstOrFail();

        $this->actingAs($this->admin())->post("/admin/laporan/bahan/{$material->id}/pesan")
            ->assertSessionHas('status');

        $this->assertNotNull($material->fresh()->ordered_at);
    }
}
