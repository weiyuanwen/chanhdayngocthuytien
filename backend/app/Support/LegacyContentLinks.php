<?php

namespace App\Support;

use App\Models\Article;
use App\Models\HomepageContent;
use App\Models\Product;
use DOMDocument;
use DOMXPath;

class LegacyContentLinks
{
    private ?array $paths = null;

    public function rewrite(string $html): string
    {
        $html = SiteDomain::normalize($html);
        if (! str_contains($html, 'href=') && ! str_contains($html, 'src=')) {
            return $html;
        }

        $document = new DOMDocument;
        $document->loadHTML('<meta charset="UTF-8"><body>'.$html.'</body>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        foreach ($xpath->query('//body//img[@src]') as $image) {
            $parts = parse_url($image->getAttribute('src'));
            $path = strtolower(rtrim($parts['path'] ?? '', '/'));
            if ($path === '/wp-content/uploads/2026/06/giong-chanh-day-ntt-one-1-1-1024x1024.jpg') {
                $image->setAttribute('src', 'https://chanhdayngocthuytien.vn/images/nursery/ntt-one.jpg');
                $image->removeAttribute('srcset');
                $image->setAttribute('width', '1024');
                $image->setAttribute('height', '1024');
                $image->removeAttribute('style');
            }
        }

        foreach ($xpath->query('//body//a[@href]') as $link) {
            $href = $link->getAttribute('href');
            $parts = parse_url($href);
            if ($parts === false) {
                continue;
            }

            $host = strtolower($parts['host'] ?? '');
            $path = $parts['path'] ?? '/';
            if ($host !== '' && ! in_array($host, ['chanhdayngocthuytien.vn', 'www.chanhdayngocthuytien.vn'], true)) {
                continue;
            }
            if ($host === '' && ! str_starts_with($href, '/')) {
                continue;
            }

            $path = rtrim($path, '/') ?: '/';
            if (in_array($path, ['/tai-khoan', '/gio-hang'], true)) {
                $parent = $link->parentNode;
                if ($parent?->nodeName === 'p' && trim($parent->textContent) === 'Xem thêm: '.trim($link->textContent)) {
                    $parent->parentNode->removeChild($parent);
                } else {
                    $link->removeAttribute('href');
                    $link->removeAttribute('target');
                }
                continue;
            }

            $target = $this->paths()[$path] ?? null;
            if ($target !== null) {
                $fragment = isset($parts['fragment']) && ! str_contains($target, '#') ? '#'.$parts['fragment'] : '';
                $link->setAttribute('href', $target.$fragment);
                $link->removeAttribute('target');
            }
        }

        $result = '';
        foreach ($document->getElementsByTagName('body')->item(0)?->childNodes ?? [] as $node) {
            $result .= $document->saveHTML($node);
        }

        return $result;
    }

    private function paths(): array
    {
        if ($this->paths !== null) {
            return $this->paths;
        }

        $paths = [
            '/' => '/', '/trang-chu' => '/', '/trang-chu-ntt-v4' => '/',
            '/thanh-toan' => '/chinh-sach-thanh-toan',
            '/cua-hang' => '/#products', '/san-pham' => '/#products',
            '/thuong-hieu/ngoc-thuy-tien' => '/gioi-thieu',
            '/category/kinh-nghiem-trong-chanh-day' => '/danh-muc/kinh-nghiem-trong-chanh-day',
            '/category/ban-giong-chanh-day' => '/danh-muc/ban-giong-chanh-day',
            '/video-ky-thuat' => '/video-ky-thuat',
            '/video-kinh-nghiem-trong-chanh-day' => '/video-ky-thuat',
        ];
        foreach (Article::query()->where('is_published', true)->pluck('slug') as $slug) {
            $paths['/'.$slug] = '/bai-viet/'.$slug;
        }
        foreach (HomepageContent::staticPages(HomepageContent::find(1)?->published ?? []) as $page) {
            $paths['/trang/'.$page['slug']] = '/'.$page['slug'];
        }
        foreach (Product::query()->where('is_active', true)->pluck('slug') as $slug) {
            $paths['/giong-'.$slug] = '/san-pham/'.$slug;
        }

        return $this->paths = $paths;
    }
}
