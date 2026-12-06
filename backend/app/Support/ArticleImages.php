<?php

namespace App\Support;

use App\Models\WebsiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ArticleImages
{
    public const PREFIX = '/api/anh-bai-viet/';

    private const LEGACY_PREFIX = '/api/article-images/';

    public function show(string $path): StreamedResponse|RedirectResponse
    {
        $asset = MediaLibrary::findByPublishedPath($path);
        $disk = Storage::disk('public');
        abort_unless($asset, 404);
        if ($asset->disk === 'r2') {
            $setting = WebsiteSetting::current();
            if (! empty($setting->options['r2_enabled']) && ($url = R2Media::publicUrl($setting, $asset->path))) {
                return redirect()->away($url);
            }
        }
        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path);
        abort_unless($mime === $asset->mime_type && isset(MediaLibrary::MIMES[$mime]), 404);

        return $disk->response($path, basename($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public static function normalizeCopiedLinks(string $html): string
    {
        $origins = array_unique([rtrim(url('/'), '/'), rtrim((string) config('app.url'), '/')]);
        $prefixes = [];
        foreach (array_filter($origins) as $origin) {
            foreach ([self::PREFIX, self::LEGACY_PREFIX] as $path) {
                $prefixes[] = preg_quote($origin.$path, '~');
            }
        }

        return preg_replace(
            '~(<img\b[^>]*?\ssrc\s*=\s*["\'])(?:'.implode('|', $prefixes).')('.MediaLibrary::EDITORIAL_PATH.')(?=["\'])~i',
            '$1'.self::PREFIX.'$2',
            $html,
        );
    }

    public static function rewrite(string $html, callable $url): string
    {
        return preg_replace_callback(
            '~(<img\b[^>]*?\ssrc=")(?:'.preg_quote(self::PREFIX, '~').'|'.preg_quote(self::LEGACY_PREFIX, '~').')('.MediaLibrary::EDITORIAL_PATH.')"~i',
            fn (array $match): string => $match[1].e($url($match[2])).'"',
            $html,
        );
    }
}
