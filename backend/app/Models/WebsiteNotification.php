<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteNotification extends Model
{
    protected $fillable = ['event', 'record_id', 'published_at', 'delivered_at', 'cancelled_at', 'attempts'];

    protected $casts = ['published_at' => 'datetime', 'delivered_at' => 'datetime', 'cancelled_at' => 'datetime'];
}
