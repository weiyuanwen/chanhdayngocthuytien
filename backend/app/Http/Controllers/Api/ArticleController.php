<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ArticleController extends Controller
{
    private function publicArticles(): Builder
    {
        return Article::query()->where('is_published', true)
            ->where(fn(Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function index(): JsonResponse
    {
        // Legacy array contract kept for existing clients. Prefer /api/v2/articles.
        return response()->json($this->publicArticles()
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'body', 'image_url', 'published_at']));
    }

    public function summaries(Request $request): JsonResponse
    {
        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ]);
        $page = (int) ($data['page'] ?? 1);
        $perPage = (int) ($data['per_page'] ?? 12);
        $items = $this->publicArticles()
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate($perPage, ['id', 'title', 'slug', 'category', 'excerpt', 'image_url', 'published_at'], 'page', $page);
        return response()->json([
            'data' => $items->items(),
            'meta' => ['page' => $items->currentPage(), 'per_page' => $items->perPage(),
                'total' => $items->total(), 'last_page' => $items->lastPage()],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $article = $this->publicArticles()->where('slug', $slug)
            ->firstOrFail(['id', 'title', 'slug', 'category', 'excerpt', 'body', 'image_url', 'published_at']);

        // Admin-edited HTML must be sanitized when exposed to API clients, too.
        $config = (new HtmlSanitizerConfig())->allowSafeElements()->allowRelativeLinks()
            ->allowRelativeMedias()->allowLinkSchemes(['https', 'http', 'tel', 'mailto'])
            ->allowMediaSchemes([])->withMaxInputLength(1000000);
        $article->body = (new HtmlSanitizer($config))->sanitize($article->body ?? '');

        return response()->json($article);
    }
}
