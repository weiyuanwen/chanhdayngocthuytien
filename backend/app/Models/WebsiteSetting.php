<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $fillable = ['options', 'credentials'];

    protected $hidden = ['credentials', 'r2_credentials'];

    protected $casts = ['options' => 'array', 'credentials' => 'encrypted:array', 'r2_credentials' => 'encrypted:array'];

    public static function current(): self
    {
        return static::find(1) ?? new static(['options' => []]);
    }

    public function publicOptions(): array
    {
        return array_replace([
            'maintenance' => false,
            'maintenance_message' => 'Website đang bảo trì. Vui lòng quay lại sau.',
            'sitemap_enabled' => true,
            'gtm_id' => null,
            'google_tag_id' => null,
            'google_verification' => null,
            'facebook_pixel_id' => null,
            'facebook_verification' => null,
        ], array_intersect_key($this->options ?? [], array_flip([
            'maintenance', 'maintenance_message', 'sitemap_enabled', 'gtm_id', 'google_tag_id',
            'google_verification', 'facebook_pixel_id', 'facebook_verification',
        ])));
    }
}
