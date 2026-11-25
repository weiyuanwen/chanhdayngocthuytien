<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::get('/articles', [ArticleController::class, 'index']);
// V2 list is bounded and body-free; the legacy v1 array remains stable.
Route::get('/v2/articles', [ArticleController::class, 'summaries']);
Route::get('/v2/articles/{slug}', [ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+');
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:checkout');

Route::get('/address/current/provinces', [\App\Http\Controllers\Api\AddressController::class, 'currentProvinces']);
Route::get('/address/current/provinces/{province}/wards', [\App\Http\Controllers\Api\AddressController::class, 'currentWards'])->where('province', '[0-9]{2}');

Route::get('/address/provinces', [\App\Http\Controllers\Api\AddressController::class, 'provinces']);
Route::get('/address/provinces/{province}/districts', [\App\Http\Controllers\Api\AddressController::class, 'districts'])->where('province', '[0-9]{2}');
Route::get('/address/districts/{district}/wards', [\App\Http\Controllers\Api\AddressController::class, 'wards'])->where('district', '[0-9]{3}');

Route::post('/consultations', [\App\Http\Controllers\Api\ConsultationController::class, 'store'])->middleware('throttle:consultations');
