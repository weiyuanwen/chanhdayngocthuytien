<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\LegacyContentLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function __construct(private LegacyContentLinks $legacyLinks) {}

    public function index(Request $request): JsonResponse
    {
        $articles = Article::query()->where('is_published', true)
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(min(100, max(1, $request->integer('per_page', 12))))->withQueryString();

        return response()->json($articles->through(fn (Article $article) => $this->serialize($article)));
    }

    public function show(string $slug): JsonResponse
    {
        $article = Article::query()->where('is_published', true)->where('slug', $slug)->firstOrFail();

        return response()->json($this->serialize($article, includeContent: true));
    }

    private function serialize(Article $article, bool $includeContent = false): array
    {
        $data = $article->only(['id', 'slug', 'title', 'category', 'excerpt', 'image_url', 'source_url', 'is_published', 'published_at', 'created_at', 'updated_at',
            'seo_title', 'seo_description', 'social_title', 'social_description',
            'social_image_alt', 'allow_indexing',
        ]);
        $data['social_image_url'] = $article->social_image_path
            ? asset('storage/'.$article->social_image_path)
            : null;

        if ($includeContent) {
            $data['body'] = $article->body;
            $data['content_blocks'] = array_map(function (array $block): array {
                if ($block['type'] === 'text') {
                    $block['data']['html'] = Str::markdown($block['data']['text'], [
                        'html_input' => 'strip',
                        'allow_unsafe_links' => false,
                    ]);
                }

                if ($block['type'] === 'rich_text') {
                    $block['data'] = ['html' => $this->legacyLinks->rewrite(str($block['data']['html'])->sanitizeHtml()->toString())];
                }

                if (in_array($block['type'], ['image', 'video'], true)) {
                    $block['data']['url'] = asset('storage/'.$block['data']['path']);
                }

                return $block;
            }, $article->content_blocks ?? []);
        }

        return $data;
    }
}
