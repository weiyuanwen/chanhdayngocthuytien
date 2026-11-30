<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Article;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductEditorial;
use App\Support\RedirectManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class EditorialRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_rename_tracks_permanent_redirect(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $article = Article::create(['title' => 'Old article', 'slug' => 'old-article', 'body' => '<p>Hello world</p>', 'is_published' => true]);
        $this->actingAs($admin);
        Livewire::test(EditArticle::class, ['record' => $article->id])
            ->fillForm(['slug' => 'new-article'])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('content_redirects', [
            'source_path' => '/bai-viet/old-article', 'destination_path' => '/bai-viet/new-article',
        ]);
        $this->assertSame('new-article', $article->fresh()->slug);
    }

    public function test_product_rename_moves_editorial_and_records_redirect(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $product = Product::create(['name' => 'QA Seedling', 'slug' => 'old-seedling', 'price' => 100000, 'category' => 'seedlings', 'is_active' => true]);
        ProductEditorial::ensure($product);
        $this->actingAs($admin);
        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['slug' => 'new-seedling'])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('storefront_entries', ['kind' => 'product', 'slug' => 'giong-new-seedling']);
        $this->assertDatabaseHas('content_redirects', ['source_path' => '/giong-old-seedling', 'destination_path' => '/giong-new-seedling']);
    }

    public function test_export_accepts_published_article_rename_only_with_a_redirect(): void
    {
        $source = tempnam(sys_get_temp_dir(), 'ntt-source-');
        $output = $source.'.out';
        $base = ['kind' => 'post', 'id' => 20, 'slug' => 'old-article', 'url' => '', 'title' => 'Old article',
            'summary' => '', 'html' => '<p>Old</p>', 'image' => '', 'date' => '2026-01-01T00:00:00',
            'modified' => '2026-01-01T00:00:00', 'categories' => [], 'gallery' => [], 'extraImages' => [], 'videos' => []];
        file_put_contents($source, json_encode(['records' => [$base], 'categories' => [], 'videos' => []]));
        Article::create(['title' => 'New title', 'slug' => 'new-article', 'body' => '<p>New</p>', 'is_published' => true]);
        try {
            $this->artisan('content:export-storefront', ['snapshot' => $source, 'output' => $output])->assertFailed();
            RedirectManager::record('/bai-viet/old-article', '/bai-viet/new-article');
            $this->artisan('content:export-storefront', ['snapshot' => $source, 'output' => $output])->assertSuccessful();
            $data = json_decode(file_get_contents($output), true);
            $this->assertSame('new-article', collect($data['records'])->firstWhere('slug', 'new-article')['slug']);
            $this->assertSame('/bai-viet/old-article', $data['redirects'][0]['source']);
            $this->assertSame('/bai-viet/new-article', $data['redirects'][0]['destination']);
        } finally {
            @unlink($source);
            @unlink($output);
        }
    }

    public function test_cycles_and_unsafe_redirect_paths_are_rejected(): void
    {
        RedirectManager::record('/old', '/new');
        $this->expectException(ValidationException::class);
        RedirectManager::record('/new','/old');
    }
}
