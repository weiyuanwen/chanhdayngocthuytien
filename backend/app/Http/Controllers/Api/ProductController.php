<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\LegacyContentLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 12))))->withQueryString();

        return response()->json($products->through(fn (Product $product) => $this->serialize($product)));
    }
    public function show(string $slug, LegacyContentLinks $legacyLinks): JsonResponse
    {
        $product = Product::query()->where('is_active', true)->where('slug', $slug)->firstOrFail();

        return response()->json([
            ...$this->serialize($product),
            'details_html' => $product->details_html
                ? $legacyLinks->rewrite(str($product->details_html)->sanitizeHtml()->toString())
                : null,
        ]);
    }

    private function serialize(Product $product): array
    {
        return [
            ...$product->toArray(),
            'image_url' => $product->cover_path ? asset('storage/'.$product->cover_path) : $product->image_url,
            'social_image_url' => $product->social_image_path ? asset('storage/'.$product->social_image_path) : null,
        ];
    }
}
