<?php

namespace App\Support;

use App\Models\Product;
use App\Models\StorefrontEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProductEditorial
{
    public static function slug(Product $product): string
    {
        return 'giong-'.$product->slug;
    }

    public static function ensure(Product $product): StorefrontEntry
    {
        return DB::transaction(function () use ($product): StorefrontEntry {
            $slug = self::slug($product);
            $entry = StorefrontEntry::query()->where('kind', 'product')->where('slug', $slug)->first();
            if ($entry) {
                return $entry;
            }
            // New catalog entries begin as drafts: public storefront snapshots
            // must not silently publish incomplete pages or broken media.
            $record = [
                'kind' => 'product', 'id' => $product->getKey(), 'slug' => $slug, 'url' => '',
                'title' => $product->name, 'summary' => $product->description ?? '',
                'html' => '', 'date' => now()->toIso8601String(), 'modified' => now()->toIso8601String(),
                'categories' => [], 'image' => $product->image_url ?? '',
                'gallery' => [], 'extraImages' => [], 'videos' => [],
                'sku' => $product->slug, 'price' => $product->price,
                'regularPrice' => $product->compare_price ?? $product->price,
            ];

            return StorefrontEntry::create([
                'kind' => 'product', 'slug' => $slug, 'title' => $product->name,
                'summary' => $product->description, 'image_url' => $product->image_url,
                'body' => '', 'source_metadata' => $record, 'is_published' => false,
            ]);
        });
    }

    public static function validateForRelease(Product $product, StorefrontEntry $entry): void
    {
        if ($entry->kind !== 'product' || $entry->slug !== self::slug($product) ||
            ! $entry->is_published || blank($entry->title) || blank($entry->body) ||
            blank($entry->image_url) || ! $product->is_active) {
            throw ValidationException::withMessages([
                'product' => 'Sản phẩm cần hoạt động, nội dung, ảnh và trạng thái xuất bản hợp lệ.',
            ]);
        }
    }
}
