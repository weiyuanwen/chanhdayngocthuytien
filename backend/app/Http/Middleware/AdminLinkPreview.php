<?php

namespace App\Http\Middleware;

use App\Models\Article;
use App\Models\Product;
use App\Support\SiteDomain;
use Closure;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Pages\Page;
use Filament\Resources\Pages\Page as ResourcePage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Link-preview crawlers (Zalo, Messenger, Telegram…) are never logged in, so an
 * admin link normally previews as a bare login redirect. Serve them a small
 * Open Graph page instead. Only already-public content (published articles,
 * active products) exposes details; every other record shows a generic label.
 * Extends Filament's Authenticate because middleware priority always runs auth
 * first, so a separate middleware would never see the guest crawler.
 */
final class AdminLinkPreview extends Authenticate
{
    // Link unfurlers only: search engine bots must keep getting the login redirect.
    private const CRAWLERS = '~facebookexternalhit|facebot|zalo|telegrambot|slackbot|twitterbot|whatsapp|discordbot|linkedinbot|skypeuripreview|viber|line/|embedly|redditbot|applebot~i';

    private const BRAND = 'Quản trị Ngọc Thủy Tiên';

    public function handle($request, Closure $next, ...$guards): Response
    {
        if (! $request->isMethod('GET')
            || ! preg_match(self::CRAWLERS, (string) $request->userAgent())
            || Filament::auth()->check()) {
            return parent::handle($request, $next, ...$guards);
        }

        return response()
            ->view('filament.link-preview', self::meta($request))
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** @return array{title: string, description: string, image: string, url: string} */
    public static function meta(Request $request): array
    {
        $meta = [
            'title' => self::BRAND,
            'description' => 'Trang quản trị nội bộ Ngọc Thủy Tiên. Đăng nhập để xem nội dung.',
            'image' => asset('images/logo-ngoc-thuy-tien.png'),
            'url' => $request->fullUrl(),
        ];

        $page = $request->route()?->getControllerClass();
        if (! is_string($page) || ! is_subclass_of($page, Page::class)) {
            return $meta;
        }

        if (! is_subclass_of($page, ResourcePage::class)) {
            $meta['title'] = $page::getNavigationLabel().' · '.self::BRAND;

            return $meta;
        }

        $resource = $page::getResource();
        $record = $request->route('record');
        $label = Str::ucfirst($resource::getModelLabel());

        if ($record === null) {
            $meta['title'] = (str_starts_with(class_basename($page), 'Create') ? 'Tạo '.$resource::getModelLabel() : $resource::getNavigationLabel()).' · '.self::BRAND;

            return $meta;
        }

        $meta['title'] = $label.' #'.$record.' · '.self::BRAND;

        if ($resource::getModel() === Article::class && $article = Article::where('is_published', true)->find($record)) {
            $meta['title'] = ($article->social_title ?: ($article->seo_title ?: $article->title)).' · '.$label;
            $meta['description'] = self::plain($article->social_description ?: ($article->seo_description ?: $article->excerpt)) ?: $meta['description'];
            $social = $article->social_image_path && Storage::disk('public')->exists($article->social_image_path);
            $meta['image'] = self::absolute($social ? asset('storage/'.$article->social_image_path) : $article->image_url) ?? $meta['image'];
        } elseif ($resource::getModel() === Product::class && $product = Product::where('is_active', true)->find($record)) {
            $meta['title'] = $product->name.' · '.$label;
            $meta['description'] = self::plain($product->editorial_intro ?: $product->description) ?: $meta['description'];
            $meta['image'] = self::absolute($product->publicImageUrl()) ?? $meta['image'];
        }

        return $meta;
    }

    private static function plain(?string $text): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags(SiteDomain::normalize($text) ?? ''))), 200);
    }

    private static function absolute(?string $url): ?string
    {
        $url = SiteDomain::normalize($url);
        if (! $url) {
            return null;
        }

        // Storefront assets such as /images/... live on the frontend origin, not the admin host.
        return str_starts_with($url, '/') && ! str_starts_with($url, '//') ? 'https://chanhdayngocthuytien.vn'.$url : $url;
    }
}
