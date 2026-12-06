<?php

use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\PublicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', \App\Http\Controllers\MobileHomeController::class)->name('mobile.home');

// Same-session authenticated CMS media API; never exposed to public visitors.
Route::middleware('web')->prefix('admin/media-api')->name('admin.media.')->group(function () {
    Route::get('/', [MediaLibraryController::class, 'index'])->name('index');
    Route::get('/{media}/preview/{size}', [MediaLibraryController::class, 'preview'])
        ->whereIn('size', ['small', 'large'])->name('preview');
    Route::post('/', [MediaLibraryController::class, 'upload'])->name('upload')->middleware('throttle:30,1');
    Route::patch('/{media}', [MediaLibraryController::class, 'update'])->name('update');
    Route::delete('/{media}', [MediaLibraryController::class, 'destroy'])->name('destroy');
    Route::patch('/{media}/restore', [MediaLibraryController::class, 'restore'])->name('restore');
});
Route::get('/admin/publication-api/{publication}/candidate', [PublicationController::class, 'download'])
    ->name('admin.publication.download')->middleware('web');
