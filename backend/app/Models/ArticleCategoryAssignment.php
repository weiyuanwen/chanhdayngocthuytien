<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ArticleCategoryAssignment extends Pivot
{
    protected $table = 'article_article_category';
}
