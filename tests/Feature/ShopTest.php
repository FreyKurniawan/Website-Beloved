<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function variant(string $slug, string $size): ProductVariant
    {
        return ProductVariant::whereHas('product', fn($q) => $q->where('slug', $slug))
            ->where('size', $size)
            ->firstOrFail();
    }

    private function frey(): User
    {
        return User::where('email', 'frey@beloved.test')->firstOrFail();
    }

    private function checkoutData(array $override = []): array
    {
        return array_merge([
            'recipient_name' => 'Frey Kurniawan',
            'recipient_phone' => '+6281298421092',
            'shipping_address' => 'Senopati Residence, Kebayoran Baru',
            'shipping_city' => 'Jakarta Selatan',
            'shipping_code' => 'REG',
            'payment_method' => 'qris',
        ], $override);
    }

    /** Membuat pesanan COD lalu memindahkannya ke status tertentu lewat OrderService. */
    private function orderWithStatus(User $user, ProductVariant $variant, string $status): Order
    {
        $this->actingAs($user)
            ->withSession(['cart' => [$variant->id => 1]])
            ->post('/checkout', $this->checkoutData(['payment_method' => 'cod']));

        $order = Order::latest('id')->firstOrFail();

        if ($status !== 'qc') {
            app(OrderService::class)->changeStatus($order, $status, null, null);
        }

        return $order->fresh();
    }

    public function test_tamu_dapat_menambah_item_ke_keranjang(): void
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');

        $this->post('/keranjang', ['variant_id' => $variant->id, 'quantity' => 1])
            ->assertSessionHas('status');

        $this->assertSame([$variant->id => 1], session('cart'));
    }

    public function test_jumlah_tidak_boleh_melebihi_stok(): void
    {
        $variant = $this->variant('long-sleeve-all-citizen-beloved-white-regular', 'M'); // stok 2

        $this->post('/keranjang', ['variant_id' => $variant->id, 'quantity' => 3])
            ->assertSessionHas('error');

        $this->assertEmpty(session('cart', []));
    }

    public function test_batas_beli_per_akun_dijaga(): void
    {
        $l = $this->variant('long-sleeve-all-citizen-beloved-white-regular', 'L');
        $m = $this->variant('long-sleeve-all-citizen-beloved-white-regular', 'M');

        $this->post('/keranjang', ['variant_id' => $l->id, 'quantity' => 2]);
        $this->post('/keranjang', ['variant_id' => $m->id, 'quantity' => 1])->assertSessionHas('error');
    }

    public function test_voucher_vault10_hanya_untuk_tier_dua_ke_atas(): void
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');
        $nadia = User::where('email', 'nadia@beloved.test')->firstOrFail();

        $this->actingAs($nadia)->withSession(['cart' => [$variant->id => 1]])
            ->post('/keranjang/voucher', ['voucher' => 'VAULT10'])
            ->assertSessionHas('error');

        $this->actingAs($this->frey())->withSession(['cart' => [$variant->id => 1]])
            ->post('/keranjang/voucher', ['voucher' => 'VAULT10'])
            ->assertSessionHas('status');
    }

    public function test_checkout_qris_membuat_order_dan_mengurangi_stok(): void
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M'); // stok awal 60

        $this->actingAs($this->frey())
            ->withSession(['cart' => [$variant->id => 1]])
            ->post('/checkout', $this->checkoutData())
            ->assertRedirect();

        $order = Order::latest('id')->firstOrFail();

        // 110.000 + ongkir Reguler 20.000 + asuransi 5.000
        $this->assertSame(135000, (int) $order->total);
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame(59, $variant->fresh()->stock);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'method' => 'qris', 'status' => 'pending']);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'type' => 'OUT']);
    }

    public function test_simulasi_bayar_mengubah_status_menjadi_paid(): void
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');
        $frey = $this->frey();

        $this->actingAs($frey)->withSession(['cart' => [$variant->id => 1]])->post('/checkout', $this->checkoutData());
        $order = Order::latest('id')->firstOrFail();

        $this->actingAs($frey)->post("/pembayaran/{$order->order_number}/simulasi")
            ->assertRedirect(route('orders.confirmation', $order));

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_pembayaran_kedaluwarsa_membatalkan_order_dan_mengembalikan_stok(): void
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');
        $frey = $this->frey();

        $this->actingAs($frey)->withSession(['cart' => [$variant->id => 2]])->post('/checkout', $this->checkoutData());
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(58, $variant->fresh()->stock);

        Payment::where('order_id', $order->id)->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($frey)->get("/pembayaran/{$order->order_number}")->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(60, $variant->fresh()->stock);
    }

    public function test_pelanggan_tidak_bisa_melihat_pesanan_orang_lain(): void
    {
        $variant = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');

        $this->actingAs($this->frey())->withSession(['cart' => [$variant->id => 1]])->post('/checkout', $this->checkoutData());
        $order = Order::latest('id')->firstOrFail();

        $nadia = User::where('email', 'nadia@beloved.test')->firstOrFail();

        $this->actingAs($nadia)->get("/pembayaran/{$order->order_number}")->assertForbidden();
    }

    public function test_hanya_item_terpilih_yang_di_checkout(): void
    {
        $tee = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');
        $ls = $this->variant('long-sleeve-all-citizen-beloved-black-boxy-fit', 'L');
        $frey = $this->frey();

        $this->actingAs($frey)
            ->withSession(['cart' => [$tee->id => 1, $ls->id => 1]])
            ->post('/keranjang/pilih', ['selected' => [$tee->id]])
            ->assertRedirect(route('checkout.index'));

        $this->actingAs($frey)->post('/checkout', $this->checkoutData())->assertRedirect();

        $order = Order::latest('id')->firstOrFail();

        $this->assertSame(1, $order->items()->count());
        $this->assertSame([$ls->id => 1], session('cart'));
    }

    public function test_item_keranjang_dapat_dipindah_ke_wishlist(): void
    {
        $tee = $this->variant('t-shirt-beloved-love-boxy-fit', 'M');
        $frey = $this->frey();

        $this->actingAs($frey)
            ->withSession(['cart' => [$tee->id => 1]])
            ->post("/keranjang/{$tee->id}/wishlist")
            ->assertSessionHas('status');

        $this->assertDatabaseHas('wishlist_items', ['user_id' => $frey->id, 'product_id' => $tee->product_id]);
        $this->assertEmpty(session('cart', []));
    }

    public function test_pelanggan_dapat_mengonfirmasi_pesanan_diterima(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'shipped');

        $this->actingAs($this->frey())->post("/pesanan/{$order->order_number}/diterima")
            ->assertRedirect(route('orders.index', ['tab' => 'diulas']));

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);
    }

    public function test_ulasan_tersimpan_dan_hanya_boleh_sekali(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'delivered');
        $item = $order->items()->firstOrFail();

        $payload = [
            'rating' => 5,
            'fit' => 'true',
            'highlights' => ['Jahitan rapi'],
            'body' => 'Bahan tebal dan jahitannya rapi sekali.',
            'package_seal' => '1',
            'package_defect' => '1',
        ];

        $this->actingAs($this->frey())->post("/ulasan/{$item->id}", $payload)
            ->assertRedirect(route('orders.index', ['tab' => 'diterima']));

        $this->assertDatabaseHas('reviews', ['order_item_id' => $item->id, 'rating' => 5, 'fit' => 'true']);

        $this->actingAs($this->frey())->post("/ulasan/{$item->id}", $payload)->assertSessionHas('error');
        $this->assertSame(1, \App\Models\Review::where('order_item_id', $item->id)->count());
    }

    public function test_ulasan_membutuhkan_konfirmasi_kondisi_paket(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'delivered');
        $item = $order->items()->firstOrFail();

        $this->actingAs($this->frey())->post("/ulasan/{$item->id}", [
            'rating' => 4,
            'body' => 'Ulasan tanpa konfirmasi paket.',
        ])->assertSessionHasErrors(['package_seal', 'package_defect']);
    }

    public function test_ulasan_ditolak_sebelum_pesanan_diterima(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'shipped');
        $item = $order->items()->firstOrFail();

        $this->actingAs($this->frey())->get("/ulasan/{$item->id}")
            ->assertRedirect(route('orders.index'));
    }

    public function test_tukar_size_dapat_diajukan_dalam_tujuh_hari(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'delivered');
        $item = $order->items()->firstOrFail();

        $this->actingAs($this->frey())->post("/tukar-size/{$order->order_number}", [
            'order_item_id' => $item->id,
            'desired_size' => 'L',
            'reason' => 'Terlalu kecil di bahu',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('exchange_requests', ['order_item_id' => $item->id, 'desired_size' => 'L', 'status' => 'pending']);

        $this->actingAs($this->frey())->post("/tukar-size/{$order->order_number}", [
            'order_item_id' => $item->id,
            'desired_size' => 'XL',
            'reason' => 'Coba ukuran lain',
        ])->assertSessionHas('error');
    }

    public function test_tukar_size_ditolak_setelah_tujuh_hari(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'delivered');
        $order->update(['delivered_at' => now()->subDays(8)]);

        $this->actingAs($this->frey())->get("/tukar-size/{$order->order_number}")
            ->assertRedirect(route('orders.index'));
    }

    public function test_pesanan_saya_dan_beli_lagi_berfungsi(): void
    {
        $order = $this->orderWithStatus($this->frey(), $this->variant('t-shirt-beloved-love-boxy-fit', 'M'), 'delivered');
        $item = $order->items()->firstOrFail();

        foreach (['dikemas', 'dikirim', 'diterima', 'diulas', 'lainnya'] as $tab) {
            $this->actingAs($this->frey())->get("/pesanan-saya?tab={$tab}")->assertOk();
        }

        $this->actingAs($this->frey())->post("/pesanan/item/{$item->id}/beli-lagi")
            ->assertRedirect(route('cart.index'));

        $this->assertArrayHasKey($item->product_variant_id, session('cart'));
    }
}
