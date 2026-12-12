<?php

use App\Http\Controllers\Admin\ArticleImageController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\PublicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', \App\Http\Controllers\MobileHomeController::class)->name('mobile.home');

// Same-session authenticated CMS media API; never exposed to public visitors.
$registerMediaApi = function (string $prefix, bool $named = false): void {
    Route::middleware('web')->prefix($prefix)->group(function () use ($named) {
        $index = Route::get('/', [MediaLibraryController::class, 'index']);
        $preview = Route::get('/{media}/preview/{size}', [MediaLibraryController::class, 'preview'])
            ->whereIn('size', ['small', 'large']);
        $upload = Route::post('/', [MediaLibraryController::class, 'upload'])->middleware('throttle:30,1');
        $update = Route::patch('/{media}', [MediaLibraryController::class, 'update']);
        $delete = Route::delete('/{media}', [MediaLibraryController::class, 'destroy']);
        $restore = Route::patch('/{media}/restore', [MediaLibraryController::class, 'restore']);

        if ($named) {
            $index->name('admin.media.index');
            $preview->name('admin.media.preview');
            $upload->name('admin.media.upload');
            $update->name('admin.media.update');
            $delete->name('admin.media.destroy');
            $restore->name('admin.media.restore');
        }
    });
};

$registerMediaApi('quan-tri/thu-vien-anh-api', named: true);
// Keep the former media API path working for existing admin pages during rollout.
$registerMediaApi('admin/media-api');

Route::get('/quan-tri/san-pham-anh/{product}/{field}/{filename}', ProductImageController::class)
    ->where(['field' => 'cover_path|social_image_path|gallery', 'filename' => '[A-Za-z0-9_-]+\.(?i:jpe?g|png|webp)'])
    ->name('admin.products.image');

Route::get('/quan-tri/bai-viet-anh/{article}/{filename}', ArticleImageController::class)
    ->where('filename', '[A-Za-z0-9_-]+\\.(?i:jpe?g|png|webp)')
    ->name('admin.articles.image');

Route::get('/quan-tri/api-phat-hanh/{publication}/candidate', [PublicationController::class, 'download'])
    ->name('admin.publication.download')->middleware('web');
Route::get('/admin/publication-api/{publication}/candidate', [PublicationController::class, 'download'])
    ->middleware('web');

// Permanently redirect old Filament URLs so saved bookmarks keep working.
$legacyAdminSlugs = [
    'articles' => 'bai-viet',
    'carriers' => 'nha-xe',
    'consultations' => 'yeu-cau-tu-van',
    'customers' => 'khach-hang',
    'google-reports' => 'bao-cao-google',
    'manage-homepage' => 'quan-ly-trang-chu',
    'media-assets' => 'thu-vien-anh',
    'order-reports' => 'thong-ke-don-hang',
    'orders' => 'don-hang',
    'products' => 'san-pham',
    'publications' => 'phat-hanh-website',
    'staff-members' => 'nhan-vien',
    'storefront-entries' => 'trang-mo-ta-san-pham',
    'website-settings' => 'cai-dat-website',
];

Route::get('/admin/{legacyPath?}', function (?string $legacyPath = null) use ($legacyAdminSlugs) {
    $destination = '/quan-tri';

    if ($legacyPath === 'login') {
        $destination .= '/dang-nhap';
    } elseif (filled($legacyPath)) {
        [$oldSlug, $suffix] = array_pad(explode('/', $legacyPath, 2), 2, null);
        abort_unless(isset($legacyAdminSlugs[$oldSlug]), 404);
        $destination .= '/'.$legacyAdminSlugs[$oldSlug].($suffix !== null ? '/'.$suffix : '');
    }

    if ($query = request()->getQueryString()) {
        $destination .= '?'.$query;
    }

    return redirect($destination, 301);
})->where('legacyPath', '.*')->name('legacy.admin');
