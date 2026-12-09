<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'slug', 'category', 'excerpt', 'body', 'content_blocks', 'focus_keyphrase', 'image_url', 'source_url', 'is_published', 'published_at',
        'seo_title', 'seo_description', 'social_title', 'social_description',
        'social_image_path', 'social_image_alt', 'allow_indexing',
    ];

    protected function casts(): array
    {
        return ['content_blocks' => 'array', 'allow_indexing' => 'boolean', 'is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ArticleCategory::class, 'article_article_category')
            ->using(ArticleCategoryAssignment::class)
            ->orderBy('article_categories.sort_order')
            ->orderBy('article_categories.name');
    }
}
