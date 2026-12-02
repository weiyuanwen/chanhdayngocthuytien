<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaticPageImages
{
    public const FILE_PATTERN = '[A-Za-z0-9_-]+\.(?i:jpe?g|png|webp)';

    public function show(string $filename): StreamedResponse
    {
        $disk = Storage::disk('public');
        $path = 'static-pages/'.$filename;
        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, $filename, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ]);
    }

    public function rewrite(string $html): string
    {
        if (! str_contains($html, '/storage/static-pages/')) {
            return $html;
        }

        $base = rtrim(config('app.url'), '/');
        $host = parse_url($base, PHP_URL_HOST);
        $document = new DOMDocument;
        $document->loadHTML('<meta charset="UTF-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        foreach ((new DOMXPath($document))->query('//body//img[@src]') as $image) {
            $parts = parse_url($image->getAttribute('src'));
            if ($parts === false || (isset($parts['host']) && strcasecmp($parts['host'], (string) $host) !== 0)) {
                continue;
            }
            if (! preg_match('#^/storage/static-pages/('.self::FILE_PATTERN.')$#D', $parts['path'] ?? '', $match)) {
                continue;
            }
            $image->setAttribute('src', $base.'/api/static-page-images/'.$match[1]);
        }

        $result = '';
        foreach ($document->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $node) {
            $result .= $document->saveHTML($node);
        }

        return $result;
    }
}
