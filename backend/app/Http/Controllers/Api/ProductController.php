<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        // Public catalog contract: never expose internal workflow flags or timestamps.
        // Selecting only fields required by buyers also trims DB/response payload.
        return response()->json(Product::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'category', 'description', 'price', 'compare_price', 'image_url', 'tag']));
    }
}
