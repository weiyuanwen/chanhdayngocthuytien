<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WebsiteSetting;
use Illuminate\View\View;

class MobileHomeController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::query()
            ->where('is_active', true)
            ->where('category', 'seedlings')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(4)
            ->get();

        $options = WebsiteSetting::current()->publicOptions();
        $gtm = $options['gtm_id'];
        $googleTag = $options['google_tag_id'];

        return view('mobile.home', [
            'products' => $products,
            'phone' => '0987358181',
            'gtmId' => is_string($gtm) && preg_match('/^GTM-[A-Z0-9]+$/D', $gtm) ? $gtm : null,
            'googleTagId' => is_string($googleTag) && preg_match('/^(G|GT|AW)-[A-Z0-9]+$/D', $googleTag) ? $googleTag : null,
        ]);
    }
}
