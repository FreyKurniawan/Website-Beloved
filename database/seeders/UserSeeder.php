<?php
 
namespace Database\Seeders;
 
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Seeder;
 
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@beloved.test'], [
            'name' => 'Admin Toko',
            'password' => 'Admin12345!',
            'role' => 'admin',
        ]);
 
        $customers = [
            ['Frey Kurniawan', 'frey@beloved.test', '+6281298421092', 2, 'MEM-0402', 'Jakarta Selatan', 180, 74, 'L'],
            ['Sinta Maharani', 'sinta@beloved.test', '+6281200000118', 3, 'MEM-0118', 'Bandung', 166, 54, 'S'],
            ['Raka Mahendra', 'raka@beloved.test', '+6281200000389', 2, 'MEM-0389', 'Surabaya', 176, 70, 'L'],
            ['Nadia Pratiwi', 'nadia@beloved.test', '+6281200000912', 1, 'MEM-0912', 'Tangerang', 162, 52, 'M'],
            ['Dimas Santoso', 'dimas@beloved.test', '+6281200001044', 1, 'MEM-1044', 'Yogyakarta', 174, 68, 'M'],
        ];
 
        foreach ($customers as [$name, $email, $phone, $tier, $code, $city, $height, $weight, $size]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'phone' => $phone,
                'password' => 'Customer123!',
                'role' => 'customer',
                'tier' => $tier,
                'member_code' => $code,
                'city' => $city,
                'height_cm' => $height,
                'weight_kg' => $weight,
                'favorite_size' => $size,
                'terms_accepted_at' => now(),
            ]);
        }
 
        $frey = User::where('email', 'frey@beloved.test')->first();
 
        Address::updateOrCreate(['user_id' => $frey->id, 'label' => 'Rumah'], [
            'recipient_name' => 'Frey Kurniawan',
            'phone' => '+6281298421092',
            'address_line' => 'Senopati Residence, Tower B - Unit 08C, Kebayoran Baru',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12190',
            'is_primary' => true,
        ]);
    }
}
