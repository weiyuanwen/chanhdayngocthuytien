<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'description', 'price', 'compare_price', 'image_url', 'tag', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'compare_price' => 'integer', 'is_active' => 'boolean'];
    }
}
