<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleSeoWritingTest extends TestCase
{
    use RefreshDatabase;

    public function test_score_reads_unsaved_content_blocks_and_search_metadata(): void
    {
        $this->actingAs(User::factory()->create([
            'email' => 'seo-writer@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));

        Livewire::test(CreateArticle::class)
            ->assertSee('Kiểm tra hiển thị trên Google')
            ->set('data.title', 'Hướng dẫn cho nhà vườn')
            ->set('data.seo_title', 'Cách chăm sóc chanh dây')
            ->set('data.seo_description', 'Chăm sóc chanh dây sau khi trồng.')
            ->set('data.focus_keyphrase', 'chanh dây')
            ->assertSee('Dùng cụm từ khóa trong đoạn mở đầu')
            ->set('data.content_blocks', [
                ['type' => 'text', 'data' => ['text' => "Chăm sóc CHANH DÂY sau khi trồng.\n\n## Tưới nước"]],
            ])
            ->assertSee('Có đề mục H2 hoặc H3')
            ->assertSee('Có cụm từ khóa trong tiêu đề')
            ->assertSee('Có cụm từ khóa trong mô tả')
            ->assertDontSee('Dùng cụm từ khóa trong đoạn mở đầu');

        $this->assertDatabaseMissing('articles', ['title' => 'Hướng dẫn cho nhà vườn']);
    }

    public function test_writer_can_start_from_the_title_and_keep_a_custom_url(): void
    {
        $this->actingAs(User::factory()->create([
            'email' => 'seo-writer@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));

        Livewire::test(CreateArticle::class)
            ->assertSee('Viết bài')
            ->assertSee('Kiểm tra hiển thị trên Google')
            ->assertSee('Đăng bài')
            ->assertSee('Lưu bài')
            ->set('data.title', 'Cách chăm sóc chanh dây')
            ->assertFormSet(['slug' => 'cach-cham-soc-chanh-day'])
            ->set('data.slug', 'huong-dan-nha-vuon')
            ->set('data.title', 'Chăm sóc chanh dây sau khi trồng')
            ->assertFormSet(['slug' => 'huong-dan-nha-vuon'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('articles', ['slug' => 'huong-dan-nha-vuon', 'is_published' => false]);
    }

    public function test_keyphrase_can_be_saved_and_reopened_on_a_legacy_article(): void
    {
        $this->actingAs(User::factory()->create([
            'email' => 'seo-writer@chanhdayngocthuytien.vn',
            'admin_role' => 'editor',
        ]));
        $article = Article::create([
            'title' => 'Cách chăm sóc chanh dây',
            'slug' => 'qa-focus-keyphrase',
            'body' => '<p>Chanh dây cần đủ nước.</p>',
        ]);

        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->assertDontSee('Nội dung bài cũ')
            ->fillForm(['focus_keyphrase' => 'chanh dây'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('chanh dây', $article->fresh()->focus_keyphrase);
        $this->assertSame('<p>Chanh dây cần đủ nước.</p>', $article->fresh()->body);
        Livewire::test(EditArticle::class, ['record' => $article->getKey()])
            ->assertFormSet(['focus_keyphrase' => 'chanh dây'])
            ->assertSee('Có cụm từ khóa trong đoạn mở đầu');
    }
}
