<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ContentRedirect;
use App\Models\Product;
use App\Models\StorefrontEntry;
use App\Support\ArticleImages;
use App\Support\MediaLibrary;
use App\Support\SiteDomain;
use App\Support\ProductEditorial;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ExportStorefrontContent extends Command
{
    protected $signature = 'content:export-storefront {snapshot : Input snapshot} {output : New snapshot path}';

    protected $description = 'Export reviewed Laravel content for an independent Next.js release';

    public function handle(): int
    {
        $input = $this->argument('snapshot');
        $output = $this->argument('output');
        if (! is_file($input) || file_exists($output)) {
            $this->error('Input must exist; output must be a new file.');

            return self::FAILURE;
        }
        $data = json_decode(file_get_contents($input), true, 512, JSON_THROW_ON_ERROR);
        $articles = Article::all()->keyBy('slug');
        $entries = StorefrontEntry::all()->keyBy(fn ($r) => $r->kind.':'.$r->slug);
        $catalog = Product::all()->keyBy('slug');
        $original = collect($data['records']);
        $categories = collect($data['categories']);
        $seedSourceUrls = collect(json_decode(
            file_get_contents(database_path('data/journal.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        ))->pluck('source_url');
        $sourceUrls = $original->where('kind', 'post')->pluck('url')
            ->merge($seedSourceUrls)->filter()->unique()->all();
        $originalByKey = $original->keyBy(fn ($r) => $r['kind'].':'.$r['slug']);
        // A removed key is permitted only if an explicitly audited slug redirect
        // connects it to a published record of the same content kind.
        $redirects = ContentRedirect::query()->pluck('destination_path', 'source_path');
        foreach ($original as $r) {
            $kind = $r['kind'];
            $slug = $r['slug'];
            if ($kind === 'post' ? $articles->has($slug) : $entries->has($kind.':'.$slug)) {
                continue;
            }
            $oldPath = $kind === 'post' ? '/bai-viet/'.$slug : '/'.$slug;
            $destination = $redirects[$oldPath] ?? null;
            $valid = $destination && ($kind === 'post'
                ? (str_starts_with($destination, '/bai-viet/') && $articles->has(substr($destination, strlen('/bai-viet/')))
                    && $articles[substr($destination, strlen('/bai-viet/'))]->is_published)
                : ($entries->has($kind.':'.ltrim($destination, '/'))
                    && $entries[$kind.':'.ltrim($destination, '/')]->is_published));
            if (! $valid) {
                $this->error('Missing imported content or redirect: '.$kind.':'.$slug);

                return self::FAILURE;
            }
        }
        $config = (new HtmlSanitizerConfig)->allowSafeElements()->allowRelativeLinks()->allowRelativeMedias()
            ->allowLinkSchemes(['https', 'http', 'tel', 'mailto'])->allowMediaSchemes([])->withMaxInputLength(1000000);
        $sanitizer = new HtmlSanitizer($config);
        $records = [];
        $localImage = function ($url): string {
            if (blank($url)) {
                return '';
            }
            if (preg_match('~^/storage/('.MediaLibrary::EDITORIAL_PATH.')$~D', $url, $matches)) {
                $asset = MediaLibrary::findByPublishedPath($matches[1]);
                if (! $asset || ! Storage::disk('public')->exists($matches[1])) {
                    throw new \RuntimeException('CMS media not found: '.$url);
                }

                return '/images/'.$matches[1];
            }
            if (! preg_match('~^/images/[a-zA-Z0-9/_-]+\\.[a-zA-Z0-9]+$~D', $url)) {
                throw new \RuntimeException('Only approved local images may be published: '.$url);
            }

            return $url;
        };
        $safeBody = function ($html) use ($sanitizer, $localImage): string {
            $html = (string) $html;
            if (preg_match('~(?<![\w.-])(?:https?://)?staging\.chanhdayngocthuytien\.vn(?![\w.-])~i', $html)) {
                throw new \RuntimeException('Content still contains WordPress references.');
            }
            $html = SiteDomain::normalize($html);
            if (preg_match('~https?://(?:www\.)?chanhdayngocthuytien\.vn/(?:wp-content|wp-includes|wp-admin|wp-json)(?:/|\b)~i', $html)) {
                throw new \RuntimeException('Content still contains WordPress references.');
            }
            $html = preg_replace_callback('~/storage/'.MediaLibrary::EDITORIAL_PATH.'~',
                fn ($match) => $localImage($match[0]), (string) $html);

            return $sanitizer->sanitize(ArticleImages::normalizeCopiedLinks($html));
        };
        try {
            foreach ($articles as $a) {
                if (! $a->is_published || ($a->published_at && $a->published_at->isFuture())) {
                    continue;
                }
                $r = $originalByKey->get('post:'.$a->slug);
                // Do not publish historical aliases/seed stubs as duplicate articles.
                if (! $r && in_array($a->source_url, $sourceUrls, true)) {
                    continue;
                }
            // Public article routes are prefixed with /bai-viet/, so a product
            // or static page using the same slug does not collide with them.
                $body = $this->articleBody($a);
                if (blank($body)) {
                    throw new \RuntimeException('Empty published article: '.$a->slug);
                }
                if (! preg_match('/^[a-z0-9-]+$/D', $a->slug)) {
                    throw new \RuntimeException('Invalid article slug: '.$a->slug);
                }
                $cat = $categories->first(fn ($c) => mb_strtolower($c['name']) === mb_strtolower((string) $a->category));
                $r = $r ?? ['kind' => 'post', 'id' => $a->id, 'slug' => $a->slug, 'url' => '', 'categories' => [], 'gallery' => [], 'extraImages' => [], 'videos' => []];
                $r['title'] = $a->title;
                $r['summary'] = $a->excerpt ?? '';
                $r['html'] = ArticleImages::rewrite(
                    $safeBody($body),
                    fn (string $path): string => $localImage('/storage/'.$path),
                );
                $r['image'] = $localImage($a->image_url);
                $r['date'] = $a->published_at?->toIso8601String() ?? ($r['date'] ?? '');
                $r['modified'] = $a->updated_at?->toIso8601String() ?? $r['date'];
                $r['categories'] = $cat ? [$cat['id']] : ($r['categories'] ?? []);
                $records[] = $r;
            }
            foreach ($entries as $entry) {
                if (! $entry->is_published) {
                    continue;
                }
                $r = $entry->source_metadata;
                if (! in_array($entry->kind, ['page', 'product'], true)) {
                    throw new \RuntimeException('Invalid entry kind: '.$entry->slug);
                }
                if (! $r && $entry->kind === 'product') {
                    $r = ['kind' => 'product', 'id' => $entry->id, 'slug' => $entry->slug, 'url' => '',
                        'categories' => [], 'gallery' => [], 'extraImages' => [], 'videos' => [],
                        'sku' => '', 'date' => now()->toIso8601String(), 'modified' => now()->toIso8601String()];
                }
                if (! $r) {
                    throw new \RuntimeException('Invalid entry metadata: '.$entry->slug);
                }
                $r['title'] = $entry->title;
                $r['summary'] = $entry->summary ?? '';
                $r['html'] = $safeBody($entry->body ?? '');
                $r['image'] = $localImage($entry->image_url);
                if ($entry->kind === 'product') {
                    $product = $catalog->get(preg_replace('/^giong-/', '', $entry->slug));
                    if (! $product || ! $product->is_active) {
                        continue;
                    }
                    ProductEditorial::validateForRelease($product, $entry);
                    $r['sku'] = $product->slug;
                    $r['price'] = $product->price;
                    $r['regularPrice'] = $product->compare_price ?? $product->price;
                    $r['slug'] = $entry->slug;
                    $r['kind'] = 'product';
                    $r['id'] = $r['id'] ?? $product->id;
                    $r['gallery'] = $r['gallery'] ?? [];
                    $r['extraImages'] = $r['extraImages'] ?? [];
                    $r['videos'] = $r['videos'] ?? [];
                    $r['categories'] = $r['categories'] ?? [];
                }
                $records[] = $r;
            }
            // Normalize the publishing result, never create duplicate routes.
            $publishedKeys = [];
            foreach ($records as $record) {
                $key = $record['kind'].':'.$record['slug'];
                if (isset($publishedKeys[$key])) {
                    throw new \RuntimeException('Duplicate published content: '.$key);
                }
                $publishedKeys[$key] = true;
            }
            $data['records'] = $records;
            $data['redirects'] = ContentRedirect::query()->orderBy('source_path')->get(['source_path', 'destination_path'])
                ->map(fn ($redirect) => ['source' => $redirect->source_path, 'destination' => $redirect->destination_path])->all();
            $published = json_encode($records, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            preg_match_all('~/images/('.MediaLibrary::EDITORIAL_PATH.')~', $published, $mediaMatches);
            $data['media'] = [];
            foreach (array_unique($mediaMatches[1]) as $path) {
                $asset = MediaLibrary::findByPublishedPath($path);
                $disk = Storage::disk('public');
                if (! $asset || ! $disk->exists($path) || hash_file('sha256', $disk->path($path)) !== $asset->sha256) {
                    throw new \RuntimeException('Published media checksum mismatch: '.$path);
                }
                $data['media'][] = ['source' => '/images/'.$path, 'sha256' => $asset->sha256, 'size' => $asset->size_bytes];
            }
            $data['categories'] = $categories->map(function ($c) use ($records) {
                $c['count'] = count(array_filter($records, fn ($r) => $r['kind'] === 'post' && in_array($c['id'], $r['categories'], true)));

                return $c;
            })->values()->all();
            $data['importedAt'] = now()->toIso8601String();
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (file_put_contents($output, $json, LOCK_EX) === false) {
                throw new \RuntimeException('Could not write export.');
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Exported '.count($records).' public records to a new file. Review, validate assets and build before deployment.');

        return self::SUCCESS;
    }

    private function articleBody(Article $article): string
    {
        $blocks = collect($article->content_blocks ?? [])->map(function (array $block): string {
            $data = $block['data'] ?? [];

            return match ($block['type'] ?? null) {
                'text' => Str::markdown((string) ($data['text'] ?? ''), [
                    'html_input' => 'strip', 'allow_unsafe_links' => false,
                ]),
                'rich_text' => (string) ($data['html'] ?? ''),
                'image' => filled($data['path'] ?? null)
                    ? '<figure><img src="/storage/'.e($data['path']).'" alt="'.e($data['alt'] ?? '').'"></figure>'
                    : '',
                'video' => filled($data['url'] ?? null)
                    ? '<p><a href="'.e($data['url']).'">'.e($data['title'] ?? 'Xem video').'</a></p>'
                    : '',
                default => '',
            };
        })->implode("\n");

        return implode("\n", array_filter([$article->body, $blocks], fn ($html): bool => filled($html)));
    }
}
