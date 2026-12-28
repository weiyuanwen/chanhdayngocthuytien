<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AddressController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\NewsletterSubscriptionController;
use App\Http\Controllers\Api\ProductController;
use App\Support\ArticleImages;
use App\Support\LegacyContentLinks;
use App\Support\MediaLibrary;
use App\Support\StaticPageImages;
use App\Support\SiteDomain;
use Illuminate\Support\Facades\Route;

$homepage = fn () => response()->json(\App\Models\HomepageContent::publicContent());
Route::get('/trang-chu', $homepage)->name('api.trang-chu');
Route::get('/homepage', $homepage); // Backward-compatible API alias.

$staticImage = [StaticPageImages::class, 'show'];
Route::get('/anh-trang-tinh/{filename}', $staticImage)->where('filename', StaticPageImages::FILE_PATTERN)->name('api.anh-trang-tinh');
Route::get('/static-page-images/{filename}', $staticImage)->where('filename', StaticPageImages::FILE_PATTERN);

$staticPage = function (string $slug, LegacyContentLinks $legacyLinks, StaticPageImages $images) {
    $published = \App\Models\HomepageContent::find(1)?->published ?? [];
    $page = collect(\App\Models\HomepageContent::staticPages($published))->firstWhere('slug', $slug);
    abort_unless($page, 404);

    return response()->json([
        'title' => $page['title'], 'slug' => $page['slug'],
        'summary' => SiteDomain::normalize($page['summary'] ?? null), 'source_url' => SiteDomain::normalize($page['source_url'] ?? null),
        'body' => $images->rewrite($legacyLinks->rewrite(str($page['body'] ?? '')->sanitizeHtml()->toString())),
    ]);
};
Route::get('/trang-tinh/{slug}', $staticPage)->where('slug', '[a-z0-9-]+')->name('api.trang-tinh');
Route::get('/static-pages/{slug}', $staticPage)->where('slug', '[a-z0-9-]+');

$websiteSettings = fn () => response()->json(\App\Models\WebsiteSetting::current()->publicOptions());
Route::get('/cai-dat-website', $websiteSettings)->name('api.cai-dat-website');
Route::get('/website-settings', $websiteSettings); // Backward-compatible API alias.

Route::get('/dia-chi', AddressController::class)->name('api.dia-chi');
Route::get('/addresses', AddressController::class); // Backward-compatible API alias.

$products = [ProductController::class, 'index'];
Route::get('/san-pham', $products)->name('api.san-pham');
Route::get('/products', $products); // Backward-compatible API alias.

$productImage = [ProductController::class, 'image'];
$productImagePattern = ['slug' => '[a-z0-9-]+', 'variant' => 'cover-card|cover|social|gallery', 'filename' => '[A-Za-z0-9_-]+\\.(?i:jpe?g|png|webp)'];
Route::get('/san-pham/{slug}/anh/{variant}/{filename}', $productImage)->where($productImagePattern)->name('api.san-pham.anh');
Route::get('/products/{slug}/images/{variant}/{filename}', $productImage)->where($productImagePattern);

$product = [ProductController::class, 'show'];
Route::get('/san-pham/{slug}', $product)->where('slug', '[a-z0-9-]+')->name('api.san-pham.chi-tiet');
Route::get('/products/{slug}', $product)->where('slug', '[a-z0-9-]+');

$articleImage = [ArticleImages::class, 'show'];
Route::get('/anh-bai-viet/{path}', $articleImage)->where('path', MediaLibrary::EDITORIAL_PATH)->name('api.anh-bai-viet');
Route::get('/article-images/{path}', $articleImage)->where('path', MediaLibrary::EDITORIAL_PATH);

$articles = [ArticleController::class, 'index'];
Route::get('/bai-viet', $articles)->name('api.bai-viet');
Route::get('/articles', $articles); // Backward-compatible API alias.
$article = [ArticleController::class, 'show'];
Route::get('/bai-viet/{slug}', $article)->where('slug', '[a-z0-9-]+')->name('api.bai-viet.chi-tiet');
Route::get('/articles/{slug}', $article)->where('slug', '[a-z0-9-]+');

// Bản tóm tắt giới hạn trường dữ liệu, với đường dẫn tiếng Việt là chuẩn.
$articleSummaries = [ArticleController::class, 'summaries'];
Route::get('/v2/bai-viet', $articleSummaries)->name('api.v2.bai-viet');
Route::get('/v2/articles', $articleSummaries);
Route::get('/v2/bai-viet/{slug}', $article)->where('slug', '[a-z0-9-]+')->name('api.v2.bai-viet.chi-tiet');
Route::get('/v2/articles/{slug}', $article)->where('slug', '[a-z0-9-]+');

$orders = [OrderController::class, 'store'];
Route::post('/don-hang', $orders)->middleware('throttle:checkout')->name('api.don-hang');
Route::post('/orders', $orders)->middleware('throttle:checkout');

$currentProvinces = [AddressController::class, 'currentProvinces'];
Route::get('/dia-chi/hien-hanh/tinh-thanh', $currentProvinces)->name('api.dia-chi.hien-hanh.tinh-thanh');
Route::get('/address/current/provinces', $currentProvinces);
$currentWards = [AddressController::class, 'currentWards'];
Route::get('/dia-chi/hien-hanh/tinh-thanh/{province}/xa-phuong', $currentWards)->where('province', '[0-9]{2}')->name('api.dia-chi.hien-hanh.xa-phuong');
Route::get('/address/current/provinces/{province}/wards', $currentWards)->where('province', '[0-9]{2}');

$provinces = [AddressController::class, 'provinces'];
Route::get('/dia-chi/tinh-thanh', $provinces)->name('api.dia-chi.tinh-thanh');
Route::get('/address/provinces', $provinces);
$districts = [AddressController::class, 'districts'];
Route::get('/dia-chi/tinh-thanh/{province}/quan-huyen', $districts)->where('province', '[0-9]{2}')->name('api.dia-chi.quan-huyen');
Route::get('/address/provinces/{province}/districts', $districts)->where('province', '[0-9]{2}');
$wards = [AddressController::class, 'wards'];
Route::get('/dia-chi/quan-huyen/{district}/xa-phuong', $wards)->where('district', '[0-9]{3}')->name('api.dia-chi.xa-phuong');
Route::get('/address/districts/{district}/wards', $wards)->where('district', '[0-9]{3}');

$consultations = [\App\Http\Controllers\Api\ConsultationController::class, 'store'];
Route::post('/yeu-cau-tu-van', $consultations)->middleware('throttle:consultations')->name('api.yeu-cau-tu-van');
Route::post('/consultations', $consultations)->middleware('throttle:consultations');

Route::post('/dang-ky-nhan-tin', [NewsletterSubscriptionController::class, 'store'])
    ->middleware('throttle:consultations')
    ->name('api.dang-ky-nhan-tin');

Route::prefix('thong-bao-zalo')->middleware('throttle:120,1')->group(function () {
    Route::post('/xac-thuc-kenh', [\App\Http\Controllers\Api\NotificationBridgeController::class, 'authorizeChannel']);
    Route::get('/cho-gui', [\App\Http\Controllers\Api\NotificationBridgeController::class, 'pending']);
    Route::get('/{id}', [\App\Http\Controllers\Api\NotificationBridgeController::class, 'show'])->whereNumber('id');
    Route::post('/{id}/da-gui', [\App\Http\Controllers\Api\NotificationBridgeController::class, 'acknowledge'])->whereNumber('id');
});

Route::prefix('messenger/contacts')->middleware('throttle:120,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\MessengerContactController::class, 'index']);
    Route::post('/sync', [\App\Http\Controllers\Api\MessengerContactController::class, 'sync']);
    Route::post('/{conversation}/mark-sent', [\App\Http\Controllers\Api\MessengerContactController::class, 'markSent']);
    Route::post('/{conversation}/mark-blocked', [\App\Http\Controllers\Api\MessengerContactController::class, 'markBlocked']);
});

Route::prefix('zalo/contacts')->middleware('throttle:120,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\ZaloContactController::class, 'index']);
    Route::post('/{customer}/profile', [\App\Http\Controllers\Api\ZaloContactController::class, 'profile'])->whereNumber('customer');
    Route::post('/{customer}/mark-sent', [\App\Http\Controllers\Api\ZaloContactController::class, 'markSent'])->whereNumber('customer');
    Route::post('/{customer}/mark-blocked', [\App\Http\Controllers\Api\ZaloContactController::class, 'markBlocked'])->whereNumber('customer');
});
