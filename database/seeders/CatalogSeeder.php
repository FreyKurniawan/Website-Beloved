<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Drop;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        $cat = [];
        $categories = [
            'outerwear-hoodies' => 'Outerwear & Hoodies',
            'heavyweight-tees' => 'Heavyweight Tees',
            'utility-cargo' => 'Utility Cargo',
            'aksesoris' => 'Aksesoris',
        ];
        foreach ($categories as $slug => $name) {
            $cat[$slug] = Category::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $dropData = [
            ['season-04-monolith', 'Season 04: Monolith', 'LTD_CAPSULE_FALL', 'live', now()->subDays(20), 410],
            ['core-essentials', 'Core Essentials', 'BATCH_04_PERM', 'live', now()->subDays(60), 0],
            ['accessories-gear', 'Accessories & Gear', 'ARCHIVE_BATCH_02', 'live', now()->subDays(90), 0],
            ['capsule-05-cyber-archive', 'Capsule 05: Cyber Archive', 'CYBER_ARCHIVE_05', 'upcoming', Carbon::now()->next(Carbon::FRIDAY)->setTime(19, 0), 230],
            ['core-essentials-v3', 'Core Essentials V3', 'BATCH_06_PERM', 'upcoming', now()->addMonth(), 0],
            ['season-03', 'Season 03', 'SEASON_03', 'archived', now()->subMonths(16), 270],
            ['season-02', 'Season 02', 'SEASON_02', 'archived', now()->subMonths(21), 80],
            ['season-01', 'Season 01', 'SEASON_01', 'archived', now()->subMonths(25), 50],
        ];

        $drop = [];
        foreach ($dropData as [$slug, $name, $batch, $status, $release, $allocation]) {
            $drop[$slug] = Drop::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'batch_code' => $batch,
                'status' => $status,
                'release_at' => $release,
                'allocation_total' => $allocation,
                'description' => 'Rilis ' . $name . ' dengan produksi terbatas.',
            ]);
        }

        // Edisi 01-04: rilisan aktif Season 04 (total stok 14 + 28 + 42 + 6 = 90 pcs).
        $this->add($cat['outerwear-hoodies'], $drop['season-04-monolith'], [
            'name' => 'Long Sleeve // All Citizen Are Beloved White Regular',
            'slug' => 'long-sleeve-all-citizen-beloved-white-regular',
            'sku' => 'BLVD-LS-04-WHT',
            'price' => 150000,
            'cost_price' => 60000,
            'status' => 'live',
            'edition_no' => 1,
            'gsm' => 280,
            'max_per_account' => 2,
            'material' => '280 GSM Cotton',
            'description' => 'Long sleeve potongan regular dengan sablon grafis All Citizen Are Beloved pada dada dan lengan.',
        ], 'White', ['S' => 0, 'M' => 2, 'L' => 7, 'XL' => 5, 'XXL' => 0], $admin);

        $this->add($cat['outerwear-hoodies'], $drop['season-04-monolith'], [
            'name' => 'Long Sleeve // All Citizen Are Beloved Black Boxy Fit',
            'slug' => 'long-sleeve-all-citizen-beloved-black-boxy-fit',
            'sku' => 'BLVD-LS-04-BLK',
            'price' => 180000,
            'cost_price' => 72000,
            'status' => 'live',
            'edition_no' => 2,
            'gsm' => 450,
            'material' => '450 GSM French Terry',
            'description' => 'Long sleeve boxy fit berbahan French Terry tebal dengan sablon grafis All Citizen Are Beloved.',
        ], 'Black', ['S' => 4, 'M' => 8, 'L' => 8, 'XL' => 6, 'XXL' => 2], $admin);

        $this->add($cat['heavyweight-tees'], $drop['season-04-monolith'], [
            'name' => 'T-Shirt // Beloved Is Our Homies Boxy Fit',
            'slug' => 't-shirt-beloved-is-our-homies-boxy-fit',
            'sku' => 'BLVD-TEE-04-HMS',
            'price' => 110000,
            'cost_price' => 44000,
            'status' => 'live',
            'edition_no' => 3,
            'gsm' => 450,
            'material' => '450 GSM French Terry',
            'description' => 'Kaos boxy fit berbahan French Terry tebal dengan sablon Beloved Is Our Homies di bagian depan.',
        ], 'White', ['S' => 6, 'M' => 14, 'L' => 14, 'XL' => 6, 'XXL' => 2], $admin);

        // T-Shirt Beloved x Morphi memiliki dua warna, sehingga add() dipanggil dua kali.
        $morphi = [
            'name' => 'T-Shirt // Beloved x Morphi Boxy Fit',
            'slug' => 't-shirt-beloved-x-morphi-boxy-fit',
            'sku' => 'BLVD-TEE-04-MRP',
            'price' => 110000,
            'cost_price' => 44000,
            'status' => 'live',
            'edition_no' => 4,
            'gsm' => 450,
            'material' => '450 GSM French Terry',
            'description' => 'Kaos boxy fit kolaborasi Beloved x Morphi dengan sablon tipografi chrome.',
        ];
        $this->add($cat['heavyweight-tees'], $drop['season-04-monolith'], $morphi, 'White', ['M' => 1, 'L' => 2, 'XL' => 1], $admin);
        $this->add($cat['heavyweight-tees'], $drop['season-04-monolith'], $morphi, 'Black', ['L' => 1, 'XL' => 1], $admin);

        // Produk permanen (tanpa nomor edisi), sehingga tidak masuk daftar Rilisan Aktif.
        $this->add($cat['heavyweight-tees'], $drop['core-essentials'], [
            'name' => 'T-Shirt // Beloved “Love” Boxy Fit',
            'slug' => 't-shirt-beloved-love-boxy-fit',
            'sku' => 'BLVD-TEE-04-LOV',
            'price' => 110000,
            'cost_price' => 44000,
            'status' => 'live',
            'gsm' => 450,
            'material' => '450 GSM French Terry',
            'description' => 'Dirancang dengan siluet boxy drop-shoulder yang tegas untuk ruang gerak maksimal. Menggunakan bahan 450 GSM French Terry dengan jahitan double-needle flatlock dan proses acid-wash mineral yang unik di setiap helai.',
        ], 'Black', ['S' => 40, 'M' => 60, 'L' => 70, 'XL' => 30, 'XXL' => 10], $admin);

        // Capsule 05 (pre-order, status locked): 150 + 80 = 230 pcs sesuai alokasi drop.
        $this->add($cat['outerwear-hoodies'], $drop['capsule-05-cyber-archive'], [
            'name' => 'T-Shirt // Beloved “Love” Boxy Fit',
            'slug' => 't-shirt-beloved-love-boxy-fit',
            'sku' => 'BLVD-TEE-04-LOV',
            'price' => 110000,
            'cost_price' => 44000,
            'status' => 'live',
            'gsm' => 450,
            'material' => '450 GSM French Terry',
            'description' => 'Dirancang dengan siluet boxy drop-shoulder yang tegas untuk ruang gerak maksimal. Menggunakan bahan 450 GSM French Terry dengan jahitan double-needle flatlock dan proses acid-wash mineral yang unik di setiap helai.',
        ], 'Black', ['S' => 40, 'M' => 60, 'L' => 70, 'XL' => 30, 'XXL' => 10], $admin);

        $this->add($cat['outerwear-hoodies'], $drop['capsule-05-cyber-archive'], [
            'name' => 'T-Shirt // Beloved x Morphi Boxy Fit',
            'slug' => 't-shirt-beloved-x-morphi-boxy-fit',
            'sku' => 'BLVD-TEE-04-MRP',
            'price' => 110000,
            'cost_price' => 44000,
            'status' => 'live',
            'edition_no' => 4,
            'gsm' => 450,
            'material' => '450 GSM French Terry',
            'description' => 'Kaos boxy fit kolaborasi Beloved x Morphi dengan sablon tipografi chrome.',
        ], 'Black', ['M' => 25, 'L' => 35, 'XL' => 20], $admin);

        $this->add($cat['aksesoris'], $drop['accessories-gear'], [
            'name' => 'Minimalist Nylon Sling Bag',
            'slug' => 'minimalist-nylon-sling-bag',
            'sku' => 'BLVD-ACC-02-SLG',
            'price' => 350000,
            'cost_price' => 120000,
            'status' => 'live',
            'material' => 'Cordura 500D, Fidlock',
            'description' => 'Tas selempang nilon balistik dengan kunci magnetik Fidlock.',
        ], 'Matte Ballistic Black', ['ONE' => 0], $admin);

        $this->add($cat['aksesoris'], $drop['accessories-gear'], [
            'name' => 'Raw Edge Beanie',
            'slug' => 'raw-edge-beanie',
            'sku' => 'BLVD-ACC-04-BNE',
            'price' => 180000,
            'cost_price' => 70000,
            'status' => 'live',
            'material' => '100% Merino Wool, Heavy Rib',
            'description' => 'Beanie wol merino rib tebal dengan tepi mentah.',
        ], 'Charcoal', ['ONE' => 40], $admin);

        $archived = [
            ['Structured Cotton Trench', 'structured-cotton-trench', 'BLVD-ARC-01-TRN', 1850000, 'season-01'],
            ['Tactical Utility Vest', 'tactical-utility-vest', 'BLVD-ARC-02-VST', 980000, 'season-02'],
            ['Concrete Wash Zip Hoodie', 'concrete-wash-zip-hoodie', 'BLVD-ARC-03-ZIP', 890000, 'season-03'],
        ];
        foreach ($archived as [$name, $slug, $sku, $price, $season]) {
            $this->add($cat['outerwear-hoodies'], $drop[$season], [
                'name' => $name,
                'slug' => $slug,
                'sku' => $sku,
                'price' => $price,
                'cost_price' => (int) ($price * 0.4),
                'status' => 'archived',
            ], 'Standard', ['M' => 0], $admin);
        }
    }

    private function add(Category $category, Drop $drop, array $attrs, string $color, array $stockBySize, User $admin): void
    {
        $product = Product::updateOrCreate(
            ['slug' => $attrs['slug']],
            $attrs + ['category_id' => $category->id, 'drop_id' => $drop->id]
        );

        foreach ($stockBySize as $size => $stock) {
            $variant = ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'color' => $color, 'size' => (string) $size],
                ['sku' => $product->sku . '-' . strtoupper(substr($color, 0, 3)) . '-' . $size, 'stock' => $stock]
            );

            if ($stock > 0 && ! $variant->movements()->exists()) {
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'user_id' => $admin->id,
                    'type' => 'IN',
                    'quantity' => $stock,
                    'reason' => 'Stok awal',
                ]);
            }
        }
    }
}
