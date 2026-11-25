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
        Product::create([
            'name' => 'Visible seedling', 'slug' => 'visible',
            'price' => 2250000, 'category' => 'seedlings', 'is_active' => true,
            'sort_order' => 1,
        ]);
        Product::create([
            'name' => 'Unpublished seedling', 'slug' => 'hidden',
            'price' => 1, 'is_active' => false,
        ]);

        $data = $this->getJson('/api/products')->assertOk()->json();
        $this->assertCount(1, $data);
        $this->assertSame('visible', $data[0]['slug']);
        $this->assertSame(2250000, $data[0]['price']);
        $this->assertSame(
            ['id', 'name', 'slug', 'category', 'description', 'price', 'compare_price', 'image_url', 'tag'],
            array_keys($data[0])
        );
    }

    public function test_only_published_articles_expose_public_editorial_fields(): void
    {
        Article::create([
            'title' => 'Useful guidance', 'slug' => 'guidance',
            'body' => '<p>Public advice</p>', 'source_url' => 'https://internal.example/private',
            'is_published' => true, 'published_at' => now(),
        ]);
        Article::create([
            'title' => 'Unpublished draft', 'slug' => 'draft',
            'body' => '<p>Draft</p>', 'is_published' => false,
        ]);

        $data = $this->getJson('/api/articles')->assertOk()->json();
        $this->assertCount(1, $data);
        $this->assertSame('guidance', $data[0]['slug']);
        $this->assertSame('<p>Public advice</p>', $data[0]['body']);
        $this->assertSame(
            ['id', 'title', 'slug', 'category', 'excerpt', 'body', 'image_url', 'published_at'],
            array_keys($data[0])
        );
    }
}
