<?php

namespace App\Http\Controllers\Admin;

use App\Models\Article;
use App\Support\AdminPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ArticleImageController
{
    public function __invoke(Request $request, Article $article, string $filename): StreamedResponse
    {
        abort_unless(AdminPermission::allows($request->user(), 'articles'), 403);

        $path = $article->social_image_path;
        abort_unless(is_string($path)
            && preg_match('~^articles/social/[a-f0-9-]{36}\\.(?:jpg|png|webp)$~D', $path) === 1
            && hash_equals(basename($path), $filename), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);
        $type = $disk->mimeType($path);
        abort_unless(in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, $filename, [
            'Content-Type' => $type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
