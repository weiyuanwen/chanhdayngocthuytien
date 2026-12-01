<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['order_id', 'product_id', 'product_name', 'unit_price', 'quantity'];

    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'quantity' => 'decimal:2'];
    }
}
