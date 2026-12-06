<?php

namespace Tests\Feature;

use App\Filament\Resources\ArticleCategories\Pages\CreateArticleCategory;
use App\Filament\Resources\ArticleCategories\Pages\EditArticleCategory;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\MediaAsset;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ArticlePublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_article_metadata_and_see_the_preview(): void
    {
        $editor = User::factory()->create(['email' => 'editor@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->actingAs($editor);
        $this->get('/quan-tri/bai-viet/create')->assertOk();

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Bài kiểm tra',
                'slug' => 'bai-kiem-tra',
                'seo_title' => 'Tiêu đề tìm kiếm',
                'social_title' => 'Tiêu đề chia sẻ',
                'allow_indexing' => false,
            ])
            ->assertSee('Tiêu đề chia sẻ')
            ->call('create')
            ->assertHasNoFormErrors();

        $article = Article::whereSlug('bai-kiem-tra')->firstOrFail();
        $this->assertSame('Tiêu đề tìm kiếm', $article->seo_title);
        $this->assertFalse($article->allow_indexing);
        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->assertSee('Xem trước nội dung thẻ chia sẻ');
    }

    public function test_editor_can_assign_multiple_managed_categories_to_an_article(): void
    {
        $editor = User::factory()->create(['email' => 'categories@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->actingAs($editor);

        $planting = ArticleCategory::create(['name' => 'Cách trồng', 'slug' => 'cach-trong', 'is_active' => true]);
        $care = ArticleCategory::create(['name' => 'Chăm sóc cây', 'slug' => 'cham-soc-cay', 'is_active' => true]);

        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Bài có nhiều chuyên mục',
                'slug' => 'bai-co-nhieu-chuyen-muc',
                'categories' => [$planting->id, $care->id],
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $article = Article::whereSlug('bai-co-nhieu-chuyen-muc')->firstOrFail();
        $this->assertEqualsCanonicalizing([$planting->id, $care->id], $article->categories->modelKeys());
        $response = $this->getJson('/api/bai-viet/'.$article->slug)
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonFragment(['name' => 'Cách trồng'])
            ->assertJsonFragment(['name' => 'Chăm sóc cây']);
        $this->assertSame($response->json('categories.0.name'), $response->json('category'));
    }

    public function test_editor_can_manage_article_categories_and_soft_delete_them(): void
    {
        $editor = User::factory()->create(['email' => 'category-manager@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->actingAs($editor);

        $this->get('/quan-tri/chuyen-muc-bai-viet')->assertOk()->assertSee('Chuyên mục');
        Livewire::test(CreateArticleCategory::class)
            ->fillForm(['name' => 'Kinh nghiệm', 'slug' => 'kinh-nghiem', 'is_active' => true, 'sort_order' => 1])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = ArticleCategory::whereSlug('kinh-nghiem')->firstOrFail();
        Livewire::test(EditArticleCategory::class, ['record' => $category->getRouteKey()])
            ->fillForm(['name' => 'Kinh nghiệm nhà vườn', 'slug' => 'kinh-nghiem-nha-vuon', 'is_active' => true, 'sort_order' => 1])
            ->call('save')
            ->assertHasNoFormErrors();

        $category->refresh()->delete();
        $this->assertSoftDeleted('article_categories', ['id' => $category->id]);
        $this->assertDatabaseHas('article_categories', ['id' => $category->id, 'name' => 'Kinh nghiệm nhà vườn']);
    }

    public function test_article_cover_picker_shows_existing_library_images_with_a_preview(): void
    {
        Storage::fake('public');
        $editor = User::factory()->create(['email' => 'cover-picker@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->actingAs($editor);

        $path = 'editorial/aa/aaaaaaaaaaaa.webp';
        Storage::disk('public')->put($path, 'image bytes');
        $asset = MediaAsset::create([
            'disk' => 'public', 'path' => $path, 'filename' => 'cover-image.webp',
            'mime_type' => 'image/webp', 'size_bytes' => 11,
            'sha256' => hash('sha256', 'image bytes'), 'alt_text' => 'Ảnh vườn chanh dây',
        ]);

        $this->get('/quan-tri/bai-viet/create')->assertOk()
            ->assertSee('form.fi-sc-form > .fi-ac', false);
        Livewire::test(CreateArticle::class)
            ->fillForm(['title' => 'Bài có ảnh thư viện', 'slug' => 'bai-co-anh-thu-vien', 'image_url' => $asset->public_url])
            ->assertHasNoFormErrors()
            ->assertSee('src="'.$asset->public_url.'"', false);

        WebsiteSetting::create(['options' => ['r2_public_host' => 'media.example.test'], 'credentials' => []]);
        $r2Path = 'editorial/bb/bbbbbbbbbbbb.webp';
        MediaAsset::create([
            'disk' => 'r2', 'path' => $r2Path, 'filename' => 'cloud-cover.webp',
            'mime_type' => 'image/webp', 'size_bytes' => 11,
            'sha256' => hash('sha256', 'cloud image bytes'), 'alt_text' => 'Ảnh bìa trên CL R2',
        ]);
        Livewire::test(CreateArticle::class)
            ->fillForm([
                'title' => 'Bài có ảnh CL R2', 'slug' => 'bai-co-anh-cl-r2',
                'image_url' => 'https://media.example.test/'.$r2Path,
            ])
            ->assertHasNoFormErrors()
            ->assertSee('src="https://media.example.test/'.$r2Path.'"', false);
    }

    public function test_imported_articles_keep_their_slugs_and_content(): void
    {
        foreach ([
            'cach-trong-chanh-day-dung-ky-thuat',
            'vai-tro-cua-canxi-bo-va-magie-2',
            'ky-thuat-quan-ly-nuoc-tuoi',
        ] as $slug) {
            $this->getJson("/api/bai-viet/{$slug}")->assertOk()
                ->assertJsonPath('slug', $slug)->assertJsonStructure(['content_blocks' => [['data' => ['html']]]]);
        }
    }

    public function test_drafts_are_excluded_and_published_noindex_articles_remain_readable(): void
    {
        $draft = Article::create(['slug' => 'private-draft', 'title' => 'Private draft']);
        $this->getJson('/api/bai-viet')->assertOk()->assertJsonMissing(['slug' => $draft->slug]);
        $this->getJson("/api/bai-viet/{$draft->slug}")->assertNotFound();
        $this->getJson('/api/bai-viet/missing-post')->assertNotFound();

        $draft->update([
            'is_published' => true, 'allow_indexing' => false, 'seo_title' => 'Custom SEO title',
            'content_blocks' => [['type' => 'rich_text', 'data' => ['html' => '<p>Visible</p><script>alert(1)</script>']]],
        ]);
        $this->getJson("/api/bai-viet/{$draft->slug}")->assertOk()
            ->assertJsonPath('allow_indexing', false)
            ->assertJsonPath('seo_title', 'Custom SEO title')
            ->assertJsonPath('content_blocks.0.data.html', '<p>Visible</p>');
    }
}
