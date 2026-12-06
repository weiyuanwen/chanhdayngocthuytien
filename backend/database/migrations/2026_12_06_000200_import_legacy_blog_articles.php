<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacy = json_decode(file_get_contents(database_path('data/legacy-articles.json')), true, flags: JSON_THROW_ON_ERROR);
        $seedArticles = json_decode(file_get_contents(database_path('data/journal.json')), true, flags: JSON_THROW_ON_ERROR);
        $seedBlocks = collect($seedArticles)->mapWithKeys(fn (array $article): array => [$article['slug'] => $article['content_blocks']])->all();
        $categoryIds = [];

        foreach ($legacy['categories'] as $order => $category) {
            $categoryId = DB::table('article_categories')->where('slug', $category['slug'])->value('id');
            if (! $categoryId) {
                $categoryId = DB::table('article_categories')->insertGetId([
                    'name' => mb_substr($category['name'], 0, 160),
                    'slug' => mb_substr($category['slug'], 0, 180),
                    'is_active' => true,
                    'sort_order' => $order,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $categoryIds[$category['id']] = $categoryId;
        }

        foreach ($legacy['articles'] as $source) {
            $categoryNames = collect($source['categories'])
                ->map(fn (int $id): ?string => collect($legacy['categories'])->firstWhere('id', $id)['name'] ?? null)
                ->filter()->values();
            $blocks = [[
                'type' => 'rich_text',
                'data' => ['html' => $source['html']],
            ]];

            foreach ($source['videos'] as $video) {
                if (! empty($video['id'])) {
                    $blocks[] = [
                        'type' => 'youtube',
                        'data' => ['url' => 'https://www.youtube.com/watch?v='.$video['id']],
                    ];
                }
            }

            $existing = DB::table('articles')->where('slug', $source['slug'])->first();
            $existingBlocks = $existing?->content_blocks ? json_decode($existing->content_blocks, true) : null;
            $isUnchangedSeedArticle = $existing
                && isset($seedBlocks[$source['slug']])
                && $existingBlocks === $seedBlocks[$source['slug']];
            $shouldFillArticle = ! $existing
                || (! $existingBlocks && trim((string) ($existing->body ?? '')) === '')
                || $isUnchangedSeedArticle;

            if (! $existing) {
                $publishedAt = $source['published_at'] ? Carbon::parse($source['published_at'])->toDateTimeString() : now()->toDateTimeString();
                $articleId = DB::table('articles')->insertGetId([
                    'title' => $source['title'],
                    'slug' => $source['slug'],
                    'category' => $categoryNames->first(),
                    'excerpt' => mb_substr($source['summary'], 0, 500),
                    'body' => null,
                    'content_blocks' => json_encode($blocks, JSON_THROW_ON_ERROR),
                    'image_url' => $source['image_url'],
                    'source_url' => $source['source_url'],
                    'social_image_url' => $source['social_image_url'] ?? null,
                    'social_image_alt' => $source['social_image_alt'] ?? null,
                    'is_published' => true,
                    'published_at' => $publishedAt,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $articleId = $existing->id;
                if ($shouldFillArticle) {
                    $currentBody = trim((string) ($existing->body ?? ''));
                    $content = $isUnchangedSeedArticle ? $blocks : ($currentBody !== '' ? [[
                        'type' => 'rich_text',
                        'data' => ['html' => $currentBody],
                    ]] : $blocks);
                    $updates = [
                        'content_blocks' => json_encode($content, JSON_THROW_ON_ERROR),
                        'body' => null,
                    ];
                    foreach (['excerpt' => mb_substr($source['summary'], 0, 500), 'image_url' => $source['image_url'], 'source_url' => $source['source_url']] as $column => $value) {
                        if (blank($existing->{$column})) {
                            $updates[$column] = $value;
                        }
                    }
                    foreach (['social_image_url', 'social_image_alt'] as $column) {
                        if (blank($existing->{$column}) && filled($source[$column] ?? null)) {
                            $updates[$column] = $source[$column];
                        }
                    }
                    if (blank($existing->category)) {
                        $updates['category'] = $categoryNames->first();
                    }
                    if (blank($existing->published_at)) {
                        $updates['published_at'] = $source['published_at'] ? Carbon::parse($source['published_at'])->toDateTimeString() : now()->toDateTimeString();
                    }
                    $updates['updated_at'] = now();
                    DB::table('articles')->where('id', $articleId)->update($updates);
                }
            }

            foreach ($source['categories'] as $legacyCategoryId) {
                if (isset($categoryIds[$legacyCategoryId])) {
                    DB::table('article_article_category')->insertOrIgnore([
                        'article_id' => $articleId,
                        'article_category_id' => $categoryIds[$legacyCategoryId],
                    ]);
                }
            }
        }

        // Older managed articles stored their rich text in `body`; move that
        // content into the editor's rich-text block so it is visible/editable.
        DB::table('articles')->whereNull('content_blocks')->whereNotNull('body')->orderBy('id')->chunk(200, function ($articles): void {
            foreach ($articles as $article) {
                if (trim((string) $article->body) === '') {
                    continue;
                }
                DB::table('articles')->where('id', $article->id)->update([
                    'content_blocks' => json_encode([[
                        'type' => 'rich_text',
                        'data' => ['html' => $article->body],
                    ]], JSON_THROW_ON_ERROR),
                    'body' => null,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Keep imported and edited articles. Rolling back must not delete editorial content.
    }
};
