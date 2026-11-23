<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index']);
Route::get('/articles', [ArticleController::class, 'index']);
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');
