<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\JsonResponse;

class ArticleController extends Controller
{
    public function index(): JsonResponse
    {
        // Limit public fields; editorial source URLs and admin flags stay internal.
        return response()->json(Article::query()
            ->where('is_published', true)
            ->orderByDesc('published_at')
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'body', 'image_url', 'published_at']));
    }
}
