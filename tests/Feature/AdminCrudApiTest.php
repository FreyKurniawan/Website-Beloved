<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminCrudApiTest extends TestCase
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

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Produk Uji CRUD',
            'sku' => 'TST-CRUD-001',
            'category_id' => Category::firstOrFail()->id,
            'price' => 350000,
            'cost_price' => 150000,
            'discount_percent' => 0,
            'status' => 'draft',
            'color' => 'Hitam',
            'stock' => ['M' => 5, 'L' => 3],
        ], $override);
    }

    public function test_produk_baru_dapat_diubah_dan_dihapus_lewat_web(): void
    {
        $this->actingAs($this->admin())->post('/admin/produk', $this->payload())
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'TST-CRUD-001')->firstOrFail();
        $variantIds = $product->variants()->pluck('id');
        $this->assertCount(2, $variantIds);

        $this->actingAs($this->admin())
            ->put(route('admin.products.update', $product), $this->payload(['name' => 'Produk Uji Diubah', 'price' => 400000]))
            ->assertRedirect(route('admin.products.index'));
        $this->assertSame(400000, (int) $product->refresh()->price);

        $this->actingAs($this->admin())->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
        $this->assertSame(0, StockMovement::whereIn('product_variant_id', $variantIds)->count());
    }

    public function test_produk_yang_sudah_dipesan_tidak_bisa_dihapus(): void
    {
        $product = OrderItem::firstOrFail()->product;

        $this->actingAs($this->admin())->delete(route('admin.products.destroy', $product))
            ->assertSessionHas('error');

        $this->assertModelExists($product);
    }

    public function test_pelanggan_tidak_bisa_menghapus_produk(): void
    {
        $customer = User::where('email', 'frey@beloved.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)->delete(route('admin.products.destroy', $product))->assertForbidden();
        $this->assertModelExists($product);
    }

    public function test_api_admin_memerlukan_token_dan_role_admin(): void
    {
        $this->getJson('/api/admin/products')->assertUnauthorized();

        Sanctum::actingAs(User::where('email', 'frey@beloved.test')->firstOrFail());
        $this->getJson('/api/admin/products')->assertForbidden();
        $this->getJson('/api/admin/orders')->assertForbidden();
    }

    public function test_api_produk_crud_lengkap(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/admin/products', $this->payload(['name' => 'Produk Uji API', 'sku' => 'TST-API-001']))
            ->assertCreated()
            ->assertJsonPath('data.slug', 'produk-uji-api')
            ->assertJsonPath('data.total_stock', 8);

        $this->getJson('/api/admin/products?q=Uji')->assertOk()->assertJsonFragment(['sku' => 'TST-API-001']);
        $this->getJson('/api/admin/products/produk-uji-api')->assertOk()->assertJsonPath('data.status', 'draft');

        $this->putJson('/api/admin/products/produk-uji-api', $this->payload([
            'name' => 'Produk Uji API', 'sku' => 'TST-API-001', 'price' => 450000, 'status' => 'live',
        ]))->assertOk()->assertJsonPath('data.price', 450000)->assertJsonPath('data.status', 'live');

        $this->deleteJson('/api/admin/products/produk-uji-api')->assertNoContent();
        $this->getJson('/api/admin/products/produk-uji-api')->assertNotFound();
    }

    public function test_api_produk_validasi_dan_sku_unik(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/admin/products', [])->assertStatus(422)->assertJsonValidationErrors(['name', 'sku', 'price']);

        $this->postJson('/api/admin/products', $this->payload())->assertCreated();
        $this->postJson('/api/admin/products', $this->payload(['name' => 'Produk Lain']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('sku');
    }

    public function test_api_hapus_produk_yang_sudah_dipesan_menghasilkan_409(): void
    {
        Sanctum::actingAs($this->admin());
        $product = OrderItem::firstOrFail()->product;

        $this->deleteJson("/api/admin/products/{$product->slug}")->assertStatus(409)->assertJsonStructure(['message']);
        $this->assertModelExists($product);
    }

    public function test_api_admin_pesanan_daftar_dan_detail(): void
    {
        Sanctum::actingAs($this->admin());

        $number = $this->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonStructure(['data' => [['order_number', 'status', 'total', 'customer']], 'meta'])
            ->json('data.0.order_number');

        $this->getJson("/api/admin/orders/{$number}")
            ->assertOk()
            ->assertJsonPath('data.order_number', $number)
            ->assertJsonStructure(['data' => ['items' => [['product_name', 'quantity']]]]);
    }
}
