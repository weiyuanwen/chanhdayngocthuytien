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
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $perPage = (int) ($data['per_page'] ?? 12);

        $products = Product::query()->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->paginate($perPage)
            ->through(fn (Product $product) => $this->serialize($product));

        return response()->json([
            'data' => $products->items(),
            'links' => [
                'first' => $products->url(1),
                'last' => $products->url($products->lastPage()),
                'prev' => $products->previousPageUrl(),
                'next' => $products->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $products->currentPage(),
                'per_page' => $products->perPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(string $slug, LegacyContentLinks $legacyLinks): JsonResponse
    {
        $product = Product::query()->where('is_active', true)->where('slug', $slug)->firstOrFail();
        $data = $this->serialize($product);
        $data['details_html'] = $product->details_html
            ? $legacyLinks->rewrite(str($product->details_html)->sanitizeHtml()->toString())
            : null;

        return response()->json($data);
    }

    private function serialize(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'category' => $product->category,
            'description' => $product->description,
            'price' => $product->price,
            'compare_price' => $product->compare_price,
            'image_url' => $product->cover_path ? asset('storage/'.$product->cover_path) : $product->image_url,
            'tag' => $product->tag,
            'sku' => $product->sku,
            'brand_name' => $product->brand_name,
            'brand_url' => $product->brand_url,
            'category_url' => $product->category_url,
            'social_image_url' => $product->social_image_path ? asset('storage/'.$product->social_image_path) : null,
            'image_alt' => $product->image_alt,
        ];
    }
}
