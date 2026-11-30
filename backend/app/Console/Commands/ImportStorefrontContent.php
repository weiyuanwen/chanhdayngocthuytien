<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\HomepageContent;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ImportStorefrontContent extends Command
{
    protected $signature = 'content:import-storefront {file}';
    protected $description = 'Hợp nhất nội dung website cũ vào dữ liệu đang quản lý';

    private const PRODUCT_SLUGS = [
        'giong-chanh-day-ntt-one' => 'chanh-day-ntt-one',
        'giong-chanh-day-ntt-gold' => 'chanh-day-ntt-gold',
        'giong-chanh-day-summit' => 'chanh-day-summit',
        'giong-chanh-day-dai-nong-1' => 'chanh-day-dai-nong-1',
    ];

    private const ROUTED_PAGES = [
        'tai-khoan', 'thanh-toan', 'gio-hang', 'cua-hang',
        'trang-chu', 'trang-chu-ntt-v4', 'video-ky-thuat', 'video-kinh-nghiem-trong-chanh-day',
    ];

    public function handle(): int
    {
        $snapshot = json_decode(file_get_contents($this->argument('file')), true, 512, JSON_THROW_ON_ERROR);
        $records = collect($snapshot['records']);
        $categories = collect($snapshot['categories'])->keyBy('id');

        $added = DB::transaction(function () use ($records, $categories, $snapshot): array {
            $articles = 0;
            foreach ($records->where('kind', 'post') as $record) {
                $html = str($record['html'])->sanitizeHtml()->toString();
                $article = Article::withTrashed()->firstOrCreate(['slug' => $record['slug']], [
                    'title' => $record['title'],
                    'category' => $categories->get($record['categories'][0] ?? null)['name'] ?? null,
                    'excerpt' => mb_substr($record['summary'], 0, 500),
                    'body' => $html,
                    'content_blocks' => $html === '' ? [] : [['type' => 'rich_text', 'data' => ['html' => $html]]],
                    'image_url' => $record['image'] ?: null,
                    'source_url' => $record['url'],
                    'is_published' => true,
                    'published_at' => $record['date'] ? Carbon::parse($record['date']) : null,
                    'allow_indexing' => true,
                ]);
                $articles += (int) $article->wasRecentlyCreated;
            }

            $products = 0;
            foreach ($records->where('kind', 'product') as $record) {
                $slug = self::PRODUCT_SLUGS[$record['slug']];
                $product = Product::withTrashed()->where('slug', $slug)->lockForUpdate()->firstOrFail();
                if ($product->trashed()) {
                    continue;
                }

                $product->sku ??= $record['sku'];
                $product->source_url ??= $record['url'];
                if (blank($product->details_html)) {
                    $product->details_html = str($record['html'])->sanitizeHtml()->toString();
                }
                $products += (int) $product->isDirty();
                $product->save();
            }

            $homepage = HomepageContent::query()->lockForUpdate()->findOrFail(1);
            foreach (['draft', 'published'] as $field) {
                $homepage->{$field} = $this->mergeHomepage(
                    $homepage->{$field} ?? [],
                    $records->where('kind', 'page'),
                    $snapshot['videos'],
                );
            }
            $homepage->save();

            return ['articles_added' => $articles, 'products_updated' => $products];
        });

        $this->info(json_encode($added, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    private function mergeHomepage(array $content, iterable $pages, array $videos): array
    {
        $existing = collect($content['static_pages'] ?? config('static_pages.initial', []))->keyBy('slug');
        foreach ($pages as $page) {
            if ($existing->has($page['slug']) || in_array($page['slug'], self::ROUTED_PAGES, true)) {
                continue;
            }

            $html = str($page['html'])->sanitizeHtml()->toString();
            if (blank($html)) {
                continue;
            }
            $existing->put($page['slug'], [
                'slug' => $page['slug'], 'title' => $page['title'],
                'summary' => $page['summary'], 'body' => $html,
                'source_url' => $page['url'], 'visible' => true,
            ]);
        }
        $content['static_pages'] = $existing->values()->all();

        $groups = collect(HomepageContent::videoGroups($content))->keyBy('key');
        $knownIds = $groups->pluck('videos')->flatten(1)->pluck('id');
        $imported = $groups->get('nguoi-moi', [
            'key' => 'nguoi-moi', 'title' => 'Cách trồng cho người mới',
            'visible' => true, 'videos' => [],
        ]);
        foreach ($videos as $video) {
            if (! $knownIds->contains($video['id']) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $video['id'])) {
                $imported['videos'][] = [...$video, 'visible' => true];
                $knownIds->push($video['id']);
            }
        }
        if ($imported['videos'] !== []) {
            $groups->put($imported['key'], $imported);
        }
        $content['video_groups'] = $groups->values()->all();

        return $content;
    }
}
