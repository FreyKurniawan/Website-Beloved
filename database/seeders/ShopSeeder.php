<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use App\Models\ShippingService;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        Voucher::updateOrCreate(['code' => 'VAULT10'], [
            'description' => 'Diskon 10 persen untuk Member Prioritas ke atas',
            'discount_percent' => 10,
            'min_subtotal' => 0,
            'min_tier' => 2,
            'is_active' => true,
        ]);

        Voucher::updateOrCreate(['code' => 'WELCOME5'], [
            'description' => 'Diskon 5 persen untuk belanja minimal Rp 500.000',
            'discount_percent' => 5,
            'min_subtotal' => 500000,
            'min_tier' => 1,
            'is_active' => true,
        ]);

        ShippingService::updateOrCreate(['code' => 'REG'], [
            'courier' => 'J&T',
            'service' => 'Reguler',
            'eta_label' => '1-2 Hari',
            'fee' => 20000,
            'is_free_eligible' => true,
            'is_active' => true,
        ]);

        ShippingService::updateOrCreate(['code' => 'INS'], [
            'courier' => 'GoSend',
            'service' => 'Instant',
            'eta_label' => '3-6 Jam',
            'fee' => 35000,
            'is_free_eligible' => false,
            'is_active' => true,
        ]);

        $love = Product::where('slug', 't-shirt-beloved-love-boxy-fit')->first();
        $reviews = [
            ['raka@beloved.test', 5, 'L', 'true', ['Bahan tebal & nyaman', 'Jahitan rapi'], 'Bahan 450 GSM solid dan jatuh sempurna. Potongan boxy pas di tinggi 176 cm, efek acid wash terlihat premium.'],
            ['nadia@beloved.test', 5, 'M', 'true', ['Jahitan rapi', 'Pengiriman cepat'], 'Jahitan flatlock rapi, chip NFC terbaca saat di-scan. Pengiriman cepat.'],
            ['dimas@beloved.test', 4, 'L', 'large', ['Sesuai foto'], 'Ukuran sedikit besar, sesuai konsep boxy. Sablon depan dan belakang terlihat tajam.'],
        ];

        foreach ($reviews as [$email, $rating, $size, $fit, $highlights, $body]) {
            $user = User::where('email', $email)->first();

            Review::updateOrCreate(
                ['product_id' => $love->id, 'user_id' => $user->id, 'order_item_id' => null],
                ['rating' => $rating, 'size_bought' => $size, 'fit' => $fit, 'highlights' => $highlights, 'body' => $body]
            );
        }
    }
}
