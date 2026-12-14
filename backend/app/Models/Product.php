<?php

namespace App\Models;

use App\Support\SiteDomain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'category', 'description', 'price', 'compare_price', 'image_url', 'tag', 'is_active', 'sort_order',
        'details', 'editorial_intro', 'growing_notes', 'plants_per_box', 'reference_price', 'source_url',
        'cover_path', 'social_image_path', 'image_alt', 'sku', 'brand_name', 'brand_url', 'category_url', 'details_html', 'gallery_images',
    ];

    protected $hidden = ['cover_path', 'social_image_path', 'details_html', 'gallery_images'];

    public function publicImageUrl(bool $card = false): ?string
    {
        if ($this->cover_path) {
            return url('/api/san-pham/'.$this->slug.'/anh/'.($card ? 'cover-card' : 'cover').'/'.rawurlencode(basename($this->cover_path)));
        }

        $path = parse_url($this->image_url ?? '', PHP_URL_PATH);
        if (is_string($path) && str_starts_with($path, '/wp-content/uploads/')) {
            $localImage = match ($this->slug) {
                'chanh-day-ntt-one' => 'ntt-one',
                'chanh-day-ntt-gold' => 'ntt-gold',
                'chanh-day-dai-nong-1' => 'dai-nong',
                'chanh-day-summit' => 'summit',
                default => null,
            };

            return $localImage
                ? 'https://chanhdayngocthuytien.vn/images/nursery/'.$localImage.'.jpg'
                : null;
        }

        return SiteDomain::normalize($this->image_url);
    }

    protected function casts(): array
    {
        return ['price' => 'integer', 'reference_price' => 'integer', 'plants_per_box' => 'integer', 'compare_price' => 'integer', 'is_active' => 'boolean', 'gallery_images' => 'array'];
    }
}
