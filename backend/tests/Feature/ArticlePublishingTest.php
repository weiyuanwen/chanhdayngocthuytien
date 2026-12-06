<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\User;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
