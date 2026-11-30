<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleV2ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_paginated_summaries_only_include_public_metadata(): void
    {
        Article::query()->delete();
        for ($i = 1; $i <= 32; $i++) {
            Article::create([
                'title' => "Article $i", 'slug' => "article-$i",
                'body' => '<p>Editorial content</p>', 'is_published' => true,
                'published_at' => now()->subDays($i),
            ]);
        }
        Article::create(['title' => 'Private', 'slug' => 'private',
            'is_published' => false, 'body' => 'Do not reveal']);
        $first = $this->getJson('/api/v2/articles?per_page=10&page=1')->assertOk();
        $first->assertJsonPath('meta.total', 32)->assertJsonCount(10, 'data');
        $this->assertArrayNotHasKey('body', $first->json('data.0'));
        $this->assertSame('article-1', $first->json('data.0.slug'));
        $this->assertSame('article-11',
            $this->getJson('/api/v2/articles?per_page=10&page=2')->assertOk()->json('data.0.slug'));
        $this->getJson('/api/v2/articles?per_page=100')->assertUnprocessable();
        $this->getJson('/api/v2/articles?page=-1')->assertUnprocessable();
    }

    public function test_detail_sanitizes_markup_and_protects_drafts(): void
    {
        Article::create([
            'title' => 'Public', 'slug' => 'public',
            'body' => '<p>Hello <a href="/cua-hang">shop</a></p><script>alert(1)</script><img src=x onerror="alert(2)">',
            'is_published' => true, 'published_at' => now(),
        ]);
        Article::create(['title' => 'Private', 'slug' => 'private',
            'is_published' => false, 'body' => 'Draft']);
        $response = $this->getJson('/api/v2/articles/public')->assertOk();
        $html = $response->json('body');
        $this->assertStringContainsString('href="/#products"', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->getJson('/api/v2/articles/private')->assertNotFound();
        $this->getJson('/api/v2/articles/unknown')->assertNotFound();
        Article::create(['title'=>'Scheduled','slug'=>'scheduled',
            'is_published'=>true,'published_at'=>now()->addDays(3),'body'=>'<p>Not live yet</p>']);
        $this->getJson('/api/v2/articles/scheduled')->assertNotFound();
        $this->getJson('/api/articles')->assertDontSee('scheduled');
        $this->getJson('/api/v2/articles')->assertJsonMissing(['slug'=>'scheduled']);
    }
}
