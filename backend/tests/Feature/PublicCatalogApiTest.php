<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_products_are_returned_without_internal_fields(): void
    {
        Product::query()->delete();
        Product::create([
            'name' => 'Visible seedling', 'slug' => 'visible',
            'price' => 2250000, 'category' => 'seedlings', 'is_active' => true,
            'sort_order' => 1,
        ]);
        Product::create([
            'name' => 'Unpublished seedling', 'slug' => 'hidden',
            'price' => 1, 'is_active' => false,
        ]);

        $response = $this->getJson('/api/san-pham')->assertOk();
        $response->assertJsonPath('meta.total', 1);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('visible', $data[0]['slug']);
        $this->assertSame(2250000, $data[0]['price']);
        $this->assertSame(
            ['id', 'name', 'slug', 'category', 'description', 'price', 'compare_price', 'image_url', 'tag', 'sku', 'brand_name', 'brand_url', 'category_url', 'social_image_url', 'image_alt', 'gallery_cover_url'],
            array_keys($data[0])
        );
    }

    public function test_only_published_articles_expose_public_editorial_fields(): void
    {
        Article::query()->delete();
        Article::create([
            'title' => 'Useful guidance', 'slug' => 'guidance',
            'body' => '<p>Public advice</p>', 'source_url' => 'https://internal.example/private',
            'is_published' => true, 'published_at' => now(),
        ]);
        Article::create([
            'title' => 'Unpublished draft', 'slug' => 'draft',
            'body' => '<p>Draft</p>', 'is_published' => false,
        ]);

        $response = $this->getJson('/api/bai-viet')->assertOk();
        $response->assertJsonPath('meta.total', 1);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('guidance', $data[0]['slug']);
        $this->assertArrayNotHasKey('body', $data[0]);
        $this->assertSame(
            ['id', 'slug', 'title', 'category', 'excerpt', 'image_url', 'source_url', 'is_published', 'published_at', 'seo_title', 'seo_description', 'social_title', 'social_description', 'social_image_alt', 'allow_indexing', 'updated_at', 'categories', 'social_image_url'],
            array_keys($data[0])
        );
    }
}
