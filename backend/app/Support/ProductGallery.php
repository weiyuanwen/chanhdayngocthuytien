<?php

namespace App\Support;

use App\Models\Product;

final class ProductGallery
{
    public static function defaults(?Product $product): array
    {
        static $defaults;
        $defaults ??= json_decode(file_get_contents(resource_path('product-gallery-defaults.json')), true, flags: JSON_THROW_ON_ERROR);

        return $defaults[$product?->slug] ?? [];
    }

    public static function uploadedPath(Product $product, string $filename): ?string
    {
        foreach ($product->gallery_images ?? [] as $image) {
            $path = $image['path'] ?? null;
            if (is_string($path) && preg_match('~^products/gallery/[a-f0-9-]{36}\.webp$~D', $path)
                && hash_equals(basename($path), $filename)) {
                return $path;
            }
        }

        return null;
    }

    public static function promoteNewUploads(?array $previous, ?array $next): array
    {
        $previousPaths = array_fill_keys(array_filter(array_column($previous ?? [], 'path'), 'is_string'), true);
        $newUploads = [];
        $remaining = [];

        foreach ($next ?? [] as $image) {
            $path = $image['path'] ?? null;

            if (is_string($path) && ! isset($previousPaths[$path])) {
                $newUploads[] = $image;
            } else {
                $remaining[] = $image;
            }
        }

        return [...$newUploads, ...$remaining];
    }

    public static function serialize(Product $product): ?array
    {
        if ($product->gallery_images === null) {
            return null;
        }

        $images = [];
        foreach ($product->gallery_images as $image) {
            $existing = $image['existing'] ?? null;
            $path = $image['path'] ?? null;
            if (is_string($existing) && in_array($existing, array_column(self::defaults($product), 'url'), true)) {
                $url = $existing;
            } elseif (is_string($path) && self::uploadedPath($product, basename($path)) === $path) {
                $url = route('api.san-pham.anh', [$product->slug, 'gallery', basename($path)]);
            } else {
                continue;
            }
            $images[$url] = ['url' => $url, 'alt' => $image['alt'] ?? ''];
        }

        return array_values($images);
    }
}
