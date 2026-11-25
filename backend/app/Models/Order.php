<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['customer_name', 'phone', 'email', 'address', 'note', 'status', 'subtotal', 'payment_method', 'confirmed_at', 'request_id', 'request_hash'];

    protected function casts(): array
    {
        return ['subtotal' => 'integer', 'confirmed_at' => 'datetime'];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
