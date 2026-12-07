<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\ArticleImages;
use App\Support\LegacyContentLinks;
use App\Support\SiteDomain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ArticleController extends Controller
{
    private function publicArticles(): Builder
    {
        return Article::query()->with('categories:id,name,slug')->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $perPage = (int) ($data['per_page'] ?? 12);

        $articles = $this->publicArticles()
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn (Article $article) => $this->serialize($article));

        return response()->json($this->paginationPayload($articles));
    }

    public function summaries(Request $request): JsonResponse
    {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ]);
        $perPage = (int) ($data['per_page'] ?? 12);

        $articles = $this->publicArticles()
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn (Article $article) => $this->serialize($article));

        return response()->json($this->paginationPayload($articles));
    }

    public function show(string $slug, LegacyContentLinks $legacyLinks): JsonResponse
    {
        $article = $this->publicArticles()->where('slug', $slug)->firstOrFail();
        $data = $this->serialize($article, includeContent: true, legacyLinks: $legacyLinks);
        $data['body'] = $legacyLinks->rewrite($this->sanitize($article->body ?? ''));

        return response()->json($data);
    }

    private function serialize(Article $article, bool $includeContent = false, ?LegacyContentLinks $legacyLinks = null): array
    {
        $data = $article->only([
            'id', 'slug', 'title', 'category', 'excerpt', 'image_url', 'source_url', 'is_published', 'published_at',
            'seo_title', 'seo_description', 'social_title', 'social_description', 'social_image_alt', 'allow_indexing', 'updated_at',
        ]);
        foreach (['title', 'excerpt', 'image_url', 'source_url', 'seo_title', 'seo_description', 'social_title', 'social_description'] as $field) {
            $data[$field] = SiteDomain::normalize($data[$field]);
        }
        $categories = $article->categories->map(fn ($category): array => [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
        ])->values();
        $data['categories'] = $categories->all();
        if ($categories->isNotEmpty()) {
            $data['category'] = $categories->first()['name'];
        } elseif ($article->categories()->withTrashed()->exists()) {
            $data['category'] = null;
        }
        $data['social_image_url'] = $article->social_image_path
            ? SiteDomain::normalize(asset('storage/'.$article->social_image_path))
            : null;

        if ($includeContent) {
            $data['content_blocks'] = array_map(function (array $block) use ($legacyLinks): array {
                if (($block['type'] ?? null) === 'text' && isset($block['data']['text'])) {
                    $block['data']['html'] = Str::markdown($block['data']['text'], [
                        'html_input' => 'strip', 'allow_unsafe_links' => false,
                    ]);
                } elseif (($block['type'] ?? null) === 'rich_text') {
                    $html = $this->sanitize($block['data']['html'] ?? '');
                    $block['data'] = ['html' => $legacyLinks ? $legacyLinks->rewrite($html) : $html];
                } elseif (in_array($block['type'] ?? null, ['image', 'video'], true) && isset($block['data']['path'])) {
                    $block['data']['url'] = SiteDomain::normalize(asset('storage/'.$block['data']['path']));
                }

                return $block;
            }, $article->content_blocks ?? []);
        }

        return $data;
    }

    private function sanitize(string $html): string
    {
        $config = (new HtmlSanitizerConfig)->allowSafeElements()->allowRelativeLinks()
            ->allowRelativeMedias()->allowLinkSchemes(['https', 'http', 'tel', 'mailto'])
            ->allowMediaSchemes([])->withMaxInputLength(1000000);

        $safe = (new HtmlSanitizer($config))->sanitize(ArticleImages::normalizeCopiedLinks($html));

        return ArticleImages::rewrite($safe, fn (string $path): string => url(ArticleImages::PREFIX.$path));
    }

    private function paginationPayload(LengthAwarePaginator $paginator): array
    {
        return [
            'data' => $paginator->items(),
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ];
    }
}
