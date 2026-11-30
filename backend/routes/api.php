<?php

use App\Http\Controllers\Api\AddressController;

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Support\LegacyContentLinks;
use Illuminate\Support\Facades\Route;

Route::get('/homepage', fn () => response()->json(\App\Models\HomepageContent::publicContent()));

Route::get('/static-pages/{slug}', function (string $slug, LegacyContentLinks $legacyLinks) {
    $published = \App\Models\HomepageContent::find(1)?->published ?? [];
    $page = collect(\App\Models\HomepageContent::staticPages($published))->firstWhere('slug', $slug);
    abort_unless($page, 404);

    return response()->json([
        'title' => $page['title'],
        'slug' => $page['slug'],
        'summary' => $page['summary'] ?? null,
        'source_url' => $page['source_url'] ?? null,
        'body' => $legacyLinks->rewrite(str($page['body'])->sanitizeHtml()->toString()),
    ]);
})->where('slug', '[a-z0-9-]+');

Route::get('/website-settings', fn () => response()->json(\App\Models\WebsiteSetting::current()->publicOptions()));
Route::get('/addresses', AddressController::class);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/articles', [ArticleController::class, 'index']);
Route::get('/articles/{slug}', [ArticleController::class, 'show']);

Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');
Route::post('/consultations', [\App\Http\Controllers\Api\ConsultationController::class, 'store'])->middleware('throttle:5,1');
