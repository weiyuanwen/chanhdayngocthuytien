<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationBridgeSetting extends Model
{
    protected $fillable = ['enabled', 'app_id', 'app_key', 'cluster', 'secrets'];

    protected $hidden = ['secrets'];

    protected $casts = ['enabled' => 'boolean', 'secrets' => 'encrypted:array'];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }
}
