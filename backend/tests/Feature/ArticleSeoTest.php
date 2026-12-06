<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\User;
use App\Support\ArticleSeo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_feedback_updates_from_unsaved_rich_text(): void
    {
        $this->actingAs(User::factory()->create([
            'email' => 'editor@chanhdayngocthuytien.vn', 'admin_role' => 'editor',
        ]));

        Livewire::test(CreateArticle::class)
            ->assertSee('0/100')
            ->set('data.title', 'Cách chăm sóc cây chanh dây')
            ->set('data.slug', 'cach-cham-soc-chanh-day')
            ->set('data.focus_keyphrase', 'chanh dây')
            ->assertSee('Dùng cụm từ khóa trong đoạn mở đầu')
            ->set('data.body', [
                'type' => 'doc',
                'content' => [
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Chăm sóc CHANH DÂY sau khi trồng.']]],
                    ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Tưới nước']]],
                ],
            ])
            ->assertDontSee('Dùng cụm từ khóa trong đoạn mở đầu')
            ->assertSee('Có đề mục H2 hoặc H3')
            ->assertSee('Cách chăm sóc cây chanh dây | Ngọc Thủy Tiên');

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_focus_keyphrase_can_be_saved_and_reopened_on_an_existing_draft(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $article = Article::create([
            'title' => 'Chăm sóc chanh dây', 'slug' => 'cham-soc-chanh-day',
            'body' => '<p>Chanh dây cần đủ nước.</p>', 'is_published' => false,
        ]);

        Livewire::test(EditArticle::class, ['record' => $article->id])
            ->fillForm(['focus_keyphrase' => 'chanh dây'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('articles', ['id' => $article->id, 'focus_keyphrase' => 'chanh dây', 'is_published' => false]);

        Livewire::test(EditArticle::class, ['record' => $article->id])
            ->assertFormSet(['focus_keyphrase' => 'chanh dây'])
            ->assertSee('Có cụm từ khóa trong đoạn mở đầu');
    }

    public function test_search_preview_trims_pasted_whitespace_and_uses_the_storefront_description_limit(): void
    {
        $opening = str_repeat('🌱', 50).'.';
        $excerpt = "\u{00A0}".$opening.' '.str_repeat('chanh dây ', 7)."\u{00A0}";

        $analysis = ArticleSeo::analyze('Chanh dây', 'chanh-day', $excerpt, '', 'chanh dây', '');

        $this->assertSame($opening, $analysis['description']);
    }
}
