<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Support\MediaLibrary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $this->getJson('/api/bai-viet')->assertDontSee('scheduled');
        $this->getJson('/api/v2/articles')->assertJsonMissing(['slug'=>'scheduled']);
    }
    public function test_legacy_domain_is_normalized_in_published_article_content(): void
    {
        Article::create([
            'title' => 'Kiểm thử tên miền', 'slug' => 'kiem-thu-ten-mien', 'is_published' => true,
            'image_url' => 'http://www.chanhdayngocthuytien.com/images/logo-ngoc-thuy-tien.png',
            'body' => '<p><a href="https://chanhdayngocthuytien.com/lien-he">chanhdayngocthuytien.com</a> <a href="https://chanhdayngocthuytien.com.example.org/">External</a></p>',
        ]);
        $article = $this->getJson('/api/bai-viet/kiem-thu-ten-mien')->assertOk()
            ->assertJsonPath('image_url', 'https://chanhdayngocthuytien.vn/images/logo-ngoc-thuy-tien.png')
            ->json();
        $this->assertStringContainsString('href="https://chanhdayngocthuytien.vn/lien-he"', $article['body']);
        $this->assertStringContainsString('>chanhdayngocthuytien.vn<', $article['body']);
        $this->assertStringContainsString('href="https://chanhdayngocthuytien.com.example.org/"', $article['body']);
    }

    public function test_inline_editorial_image_survives_api_and_storefront_export(): void
    {
        Storage::fake('public');
        $asset = MediaLibrary::register(UploadedFile::fake()->image('fruit.png', 10, 10));
        $path = '/api/anh-bai-viet/'.$asset->path;
        Article::create([
            'title' => 'Ảnh trong bài', 'slug' => 'anh-trong-bai', 'is_published' => true,
            'body' => '<p>Nội dung cũ</p>',
            'content_blocks' => [['type' => 'rich_text', 'data' => [
                'html' => '<p>Nội dung mới</p><img src="'.$path.'" alt="Quả chanh dây" onerror="alert(1)"><img src="data:image/png;base64,ABC">',
            ]]],
        ]);

        $html = $this->getJson('/api/v2/articles/anh-trong-bai')->assertOk()->json('content_blocks.0.data.html');
        $this->assertStringContainsString('src="'.url($path).'"', $html);
        $this->assertStringContainsString('alt="Quả chanh dây"', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('data:image', $html);
        $this->get($path)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $input = tempnam(sys_get_temp_dir(), 'article-snapshot-');
        $output = $input.'.output.json';
        try {
            file_put_contents($input, '{"records":[],"categories":[]}');
            $this->artisan('content:export-storefront', ['snapshot' => $input, 'output' => $output])->assertSuccessful();
            $snapshot = json_decode(file_get_contents($output), true, flags: JSON_THROW_ON_ERROR);
            $published = collect($snapshot['records'])->firstWhere('slug', 'anh-trong-bai');
            $this->assertStringContainsString('Nội dung cũ', $published['html']);
            $this->assertStringContainsString('src="/images/'.$asset->path.'"', $published['html']);
            $this->assertStringNotContainsString('onerror', $published['html']);
            $this->assertContains('/images/'.$asset->path, array_column($snapshot['media'], 'source'));
        } finally {
            unlink($input);
            if (is_file($output)) {
                unlink($output);
            }
        }
    }

}
