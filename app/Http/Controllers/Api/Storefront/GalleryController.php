<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $type = in_array($request->query('type'), ['outerwear', 'layering'], true)
            ? $request->query('type')
            : null;

        $looks = collect($this->looks())
            ->when($type, fn($c) => $c->where('type', $type))
            ->map(function ($look) {
                $look['products'] = Product::whereIn('slug', $look['slugs'])->get();

                return $look;
            });

        return view('storefront.gallery', [
            'looks' => $looks,
            'type' => $type,
            'allCount' => count($this->looks()),
        ]);
    }

    private function looks(): array
    {
        return [
            [
                'no' => '01',
                'place' => 'SCBD Concrete Walk',
                'type' => 'outerwear',
                'tag' => 'Proporsi Volume // Boxy Fit',
                'title' => 'Monolith Boxy Set',
                'text' => 'Paduan siluet bahu jatuh long sleeve hitam dengan kaos Love boxy fit. Model tinggi 180 cm mengenakan ukuran L.',
                'slugs' => ['long-sleeve-all-citizen-beloved-black-boxy-fit', 't-shirt-beloved-love-boxy-fit'],
            ],
            [
                'no' => '02',
                'place' => 'Bandung Mill Studio',
                'type' => 'layering',
                'tag' => 'Teknik Layering // Tee + Long Sleeve',
                'title' => 'Double Layer Tee',
                'text' => 'Kaos boxy Beloved Is Our Homies dilapis long sleeve putih regular untuk kontras bahan 450 GSM dan 280 GSM.',
                'slugs' => ['t-shirt-beloved-is-our-homies-boxy-fit', 'long-sleeve-all-citizen-beloved-white-regular'],
            ],
            [
                'no' => '03',
                'place' => 'Preview Capsule 05',
                'type' => 'outerwear',
                'tag' => 'Capsule 05 // Cyber Archive',
                'title' => 'Raw Edge Heavy Knit',
                'text' => 'Rajutan tebal 750 GSM dan jaket shell tahan air dari koleksi kapsul berikutnya.',
                'slugs' => ['raw-edge-heavy-knit', 'storm-shell-jacket'],
            ],
            [
                'no' => '04',
                'place' => 'Technical Shell',
                'type' => 'layering',
                'tag' => 'Layering // Utility',
                'title' => 'Street Utility Layer',
                'text' => 'Kaos Beloved x Morphi dipadukan beanie wol merino dan sling bag nilon.',
                'slugs' => ['t-shirt-beloved-x-morphi-boxy-fit', 'raw-edge-beanie', 'minimalist-nylon-sling-bag'],
            ],
        ];
    }
}
