<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Support\AdminPermission;
use App\Support\ProductGallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProductImageController
{
    public function __invoke(Request $request, Product $product, string $field, string $filename): StreamedResponse
    {
        abort_unless(AdminPermission::allows($request->user(), 'products'), 403);

        $path = $field === 'gallery' ? ProductGallery::uploadedPath($product, $filename) : $product->{$field};
        abort_unless(is_string($path) && str_starts_with($path, "products/{$field}/")
            && hash_equals(basename($path), $filename), 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);
        $type = $disk->mimeType($path);
        abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, $filename, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
