<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Drop;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $drop = Drop::status('live')->orderByDesc('release_at')->first();

        $featured = Product::live()
            ->whereNotNull('edition_no')
            ->with(['images', 'variants', 'category'])
            ->orderBy('edition_no')
            ->limit(4)
            ->get();

        return view('storefront.home', compact('drop', 'featured'));
    }
}
