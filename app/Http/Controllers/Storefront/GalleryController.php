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
                'tag' => 'Proporsi Volume // Boxy + Wide',
                'title' => 'Monolith Heavyweight Set',
                'text' => 'Paduan siluet bahu jatuh hoodie dengan celana cargo ripstop. Model tinggi 180 cm mengenakan ukuran L.',
                'slugs' => ['oversized-acid-wash-hoodie', 'heavy-duty-cargo-pants'],
            ],
            [
                'no' => '02',
                'place' => 'Bandung Mill Studio',
                'type' => 'layering',
                'tag' => 'Teknik Layering // Denim + Combed',
                'title' => 'Industrial Atelier Layer',
                'text' => 'Kontras tekstur denim 14.5 oz dengan kaos combed 280 GSM yang kokoh di bagian kerah.',
                'slugs' => ['distressed-work-jacket', 'boxy-heavyweight-tee'],
            ],
            [
                'no' => '03',
                'place' => 'Preview Capsule 05',
                'type' => 'outerwear',
                'tag' => 'Capsule 05 // Cyber Archive',
                'title' => 'Raw Edge Overshirt',
                'text' => 'Flanel tepi mentah dari koleksi kapsul berikutnya.',
                'slugs' => ['raw-edge-flannel-overshirt'],
            ],
            [
                'no' => '04',
                'place' => 'Technical Shell',
                'type' => 'layering',
                'tag' => 'Layering // Utility',
                'title' => 'Tactical Utility Layer',
                'text' => 'Celana cargo taktis dipadukan beanie wol merino.',
                'slugs' => ['tactical-wide-cargo-pants', 'raw-edge-beanie'],
            ],
        ];
    }
}
