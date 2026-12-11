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
            ['outerwear-pants', 'Outerwear & Pants', 'DROP_03_REISSUE', 'live', now()->subDays(45), 0],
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
 
        $this->add($cat['outerwear-hoodies'], $drop['season-04-monolith'], [
            'name' => 'Oversized Acid Wash Hoodie // Acid Raw', 'slug' => 'oversized-acid-wash-hoodie',
            'sku' => 'BLVD-HD-04-ACD', 'price' => 689000, 'cost_price' => 340000, 'discount_percent' => 20,
            'status' => 'live', 'edition_no' => 1, 'gsm' => 450, 'max_per_account' => 2,
            'material' => '450 GSM French Terry, 100% Indonesian',
            'description' => 'Potongan boxy drop-shoulder dengan jahitan double-needle flatlock dan proses acid-wash mineral.',
        ], 'Acid Raw', ['S' => 0, 'M' => 2, 'L' => 7, 'XL' => 5, 'XXL' => 0], $admin);
 
        $this->add($cat['heavyweight-tees'], $drop['core-essentials'], [
            'name' => 'Boxy Heavyweight Tee 280 GSM', 'slug' => 'boxy-heavyweight-tee',
            'sku' => 'BLVD-TEE-04-BLK', 'price' => 420000, 'cost_price' => 165000,
            'status' => 'live', 'edition_no' => 3, 'gsm' => 280, 'material' => '280 GSM Combed Cotton',
            'description' => 'Kaos boxy berbahan combed cotton tebal dengan kerah rib rapat.',
        ], 'Washed Onyx', ['S' => 40, 'M' => 60, 'L' => 70, 'XL' => 30, 'XXL' => 10], $admin);
 
        $this->add($cat['utility-cargo'], $drop['outerwear-pants'], [
            'name' => 'Tactical Wide Cargo Pants', 'slug' => 'tactical-wide-cargo-pants',
            'sku' => 'BLVD-PT-03-TCG', 'price' => 749000, 'cost_price' => 310000,
            'status' => 'live', 'gsm' => 320, 'material' => 'Technical Nylon Ripstop',
            'description' => 'Celana cargo wide-leg dengan saku taktis dan tali serut pada ujung kaki.',
        ], 'Olive Drab', ['28' => 15, '30' => 25, '32' => 30, '34' => 12, '36' => 6], $admin);
 
        $this->add($cat['outerwear-hoodies'], $drop['capsule-05-cyber-archive'], [
            'name' => 'Raw Edge Flannel Overshirt', 'slug' => 'raw-edge-flannel-overshirt',
            'sku' => 'BLVD-SH-05-RAW', 'price' => 680000, 'cost_price' => 260000,
            'status' => 'locked', 'material' => 'Brushed Flannel Tartan',
            'description' => 'Overshirt flanel dengan tepi mentah, alokasi pre-order Capsule 05.',
        ], 'Subdued Mud Tartan', ['M' => 150, 'L' => 150, 'XL' => 50], $admin);
 
        $this->add($cat['aksesoris'], $drop['accessories-gear'], [
            'name' => 'Minimalist Nylon Sling Bag', 'slug' => 'minimalist-nylon-sling-bag',
            'sku' => 'BLVD-ACC-02-SLG', 'price' => 350000, 'cost_price' => 120000,
            'status' => 'live', 'material' => 'Cordura 500D, Fidlock',
            'description' => 'Tas selempang nilon balistik dengan kunci magnetik Fidlock.',
        ], 'Matte Ballistic Black', ['ONE' => 0], $admin);
 
        $this->add($cat['outerwear-hoodies'], $drop['season-04-monolith'], [
            'name' => 'Distressed Work Jacket', 'slug' => 'distressed-work-jacket',
            'sku' => 'BLVD-JKT-04-IND', 'price' => 1250000, 'cost_price' => 520000,
            'status' => 'live', 'edition_no' => 4, 'material' => '14.5 oz Denim',
            'description' => 'Jaket kerja denim washed indigo dengan detail distressed.',
        ], 'Washed Indigo', ['S' => 0, 'M' => 1, 'L' => 3, 'XL' => 2, 'XXL' => 0], $admin);
 
        $this->add($cat['utility-cargo'], $drop['season-04-monolith'], [
            'name' => 'Heavy Duty Cargo Pants', 'slug' => 'heavy-duty-cargo-pants',
            'sku' => 'BLVD-CRG-04-GRY', 'price' => 920000, 'cost_price' => 400000,
            'status' => 'live', 'edition_no' => 2, 'material' => 'Ripstop Twill',
            'description' => 'Celana cargo kerja berat berbahan ripstop twill.',
        ], 'Slate Grey', ['30' => 5, '32' => 10, '34' => 8, '36' => 5], $admin);
 
        $this->add($cat['aksesoris'], $drop['accessories-gear'], [
            'name' => 'Raw Edge Beanie', 'slug' => 'raw-edge-beanie',
            'sku' => 'BLVD-ACC-04-BNE', 'price' => 180000, 'cost_price' => 70000,
            'status' => 'live', 'material' => '100% Merino Wool, Heavy Rib',
            'description' => 'Beanie wol merino rib tebal dengan tepi mentah.',
        ], 'Charcoal', ['ONE' => 40], $admin);
 
        $archived = [
            ['Structured Cotton Trench', 'structured-cotton-trench', 'BLVD-ARC-01-TRN', 1850000, 'season-01'],
            ['Tactical Utility Vest', 'tactical-utility-vest', 'BLVD-ARC-02-VST', 980000, 'season-02'],
            ['Concrete Wash Zip Hoodie', 'concrete-wash-zip-hoodie', 'BLVD-ARC-03-ZIP', 890000, 'season-03'],
            ['Atelier Heavy Tee V1', 'atelier-heavy-tee-v1', 'BLVD-ARC-03-TEE', 395000, 'season-03'],
        ];
        foreach ($archived as [$name, $slug, $sku, $price, $season]) {
            $this->add($cat['outerwear-hoodies'], $drop[$season], [
                'name' => $name, 'slug' => $slug, 'sku' => $sku, 'price' => $price,
                'cost_price' => (int) ($price * 0.4), 'status' => 'archived',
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
                ['sku' => $product->sku . '-' . $size, 'stock' => $stock]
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
