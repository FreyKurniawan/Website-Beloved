<?php
 
namespace Database\Seeders;
 
use App\Models\StoreSetting;
use Illuminate\Database\Seeder;
 
class StoreSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'brand_name' => 'BELOVED COLLECTION',
            'contact_email' => 'concierge@beloved.id',
            'warehouse_address' => 'Kemang, Jakarta Selatan',
            'free_shipping_min' => '1500000',
            'insurance_fee' => '5000',
            'qris_expiry_minutes' => '15',
            'early_access_minutes' => '45',
            'max_per_account' => '2',
        ];
 
        foreach ($settings as $name => $value) {
            StoreSetting::set($name, $value);
        }
    }
}
