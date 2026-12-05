<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_renders_the_public_seedling_catalog(): void
    {
        $this->withoutVite();

        $product = Product::create([
            'name' => 'Giống cây thử nghiệm',
            'slug' => 'giong-cay-thu-nghiem',
            'category' => 'seedlings',
            'price' => 2000000,
            'cover_path' => 'products/cover_path/seedling.webp',
            'is_active' => true,
        ]);

        $catalog = $this->getJson('/api/products')->assertOk();
        $image = $catalog->json('data.0.image_url');

        $this->get('/')
            ->assertOk()
            ->assertSee('Mua cây giống chỉ với 3 bước')
            ->assertSee($product->name)
            ->assertSee(str_replace('/images/cover/', '/images/cover-card/', $image))
            ->assertSee('2.000.000 đ');
    }
}
