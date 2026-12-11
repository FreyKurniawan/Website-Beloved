<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Drop;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $seasons = Drop::status('archived')->orderByDesc('release_at')->get();

        $products = Product::where('status', 'archived')
            ->with(['drop', 'images', 'category'])
            ->when($request->query('season'), function ($query, $season) {
                $query->whereHas('drop', fn($d) => $d->where('slug', $season));
            })
            ->orderByDesc('id')
            ->get();

        return view('storefront.archive', [
            'seasons' => $seasons,
            'products' => $products,
            'activeSeason' => $request->query('season'),
        ]);
    }
}
