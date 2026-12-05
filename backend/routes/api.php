<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Support\ArticleImages;
use App\Support\LegacyContentLinks;
use App\Support\MediaLibrary;
use App\Support\StaticPageImages;
use Illuminate\Support\Facades\Route;

Route::get('/homepage', fn () => response()->json(\App\Models\HomepageContent::publicContent()));
Route::get('/static-page-images/{filename}', [StaticPageImages::class, 'show'])
    ->where('filename', StaticPageImages::FILE_PATTERN);

Route::get('/static-pages/{slug}', function (string $slug, LegacyContentLinks $legacyLinks, StaticPageImages $images) {
    $published = \App\Models\HomepageContent::find(1)?->published ?? [];
    $page = collect(\App\Models\HomepageContent::staticPages($published))->firstWhere('slug', $slug);
    abort_unless($page, 404);

    return response()->json([
        'title' => $page['title'], 'slug' => $page['slug'],
        'summary' => $page['summary'] ?? null, 'source_url' => $page['source_url'] ?? null,
        'body' => $images->rewrite($legacyLinks->rewrite(str($page['body'] ?? '')->sanitizeHtml()->toString())),
    ]);
})->where('slug', '[a-z0-9-]+');
Route::get('/website-settings', fn () => response()->json(\App\Models\WebsiteSetting::current()->publicOptions()));
Route::get('/addresses', AddressController::class);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}/images/{variant}/{filename}', [ProductController::class, 'image'])
    ->where(['slug' => '[a-z0-9-]+', 'variant' => 'cover-card|cover|social', 'filename' => '[A-Za-z0-9_-]+\\.(?i:jpe?g|png|webp)']);
Route::get('/products/{slug}', [ProductController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::get('/article-images/{path}', [ArticleImages::class, 'show'])
    ->where('path', MediaLibrary::EDITORIAL_PATH)->name('article-images.show');
Route::get('/articles', [ArticleController::class, 'index']);
Route::get('/articles/{slug}', [ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+');
// Both article lists are paginated; v2 keeps its bounded, metadata-only contract.
Route::get('/v2/articles', [ArticleController::class, 'summaries']);
Route::get('/v2/articles/{slug}', [ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:checkout');

Route::get('/address/current/provinces', [\App\Http\Controllers\Api\AddressController::class, 'currentProvinces']);
Route::get('/address/current/provinces/{province}/wards', [\App\Http\Controllers\Api\AddressController::class, 'currentWards'])->where('province', '[0-9]{2}');

Route::get('/address/provinces', [\App\Http\Controllers\Api\AddressController::class, 'provinces']);
Route::get('/address/provinces/{province}/districts', [\App\Http\Controllers\Api\AddressController::class, 'districts'])->where('province', '[0-9]{2}');
Route::get('/address/districts/{district}/wards', [\App\Http\Controllers\Api\AddressController::class, 'wards'])->where('district', '[0-9]{3}');

Route::post('/consultations', [\App\Http\Controllers\Api\ConsultationController::class, 'store'])->middleware('throttle:consultations');
