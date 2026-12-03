<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\LegacyContentLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    public function image(string $slug, string $variant, string $filename): StreamedResponse
    {
        $product = Product::query()->where('is_active', true)->where('slug', $slug)->firstOrFail();
        $path = $variant === 'cover' ? $product->cover_path : $product->social_image_path;
        abort_unless(filled($path) && hash_equals(basename($path), $filename), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, $filename, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=3600, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ]);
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
            'image_url' => $product->cover_path
                ? url('/api/products/'.$product->slug.'/images/cover/'.rawurlencode(basename($product->cover_path)))
                : $product->image_url,
            'tag' => $product->tag,
            'sku' => $product->sku,
            'brand_name' => $product->brand_name,
            'brand_url' => $product->brand_url,
            'category_url' => $product->category_url,
            'social_image_url' => $product->social_image_path
                ? url('/api/products/'.$product->slug.'/images/social/'.rawurlencode(basename($product->social_image_path)))
                : null,
            'image_alt' => $product->image_alt,
        ];
    }
}
