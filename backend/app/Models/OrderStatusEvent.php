<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'user_id', 'previous_status', 'next_status'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
