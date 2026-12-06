<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('article_article_category', function (Blueprint $table): void {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'article_category_id']);
            $table->index('article_category_id');
        });

        DB::table('articles')->whereNotNull('category')->where('category', '<>', '')
            ->orderBy('id')->select(['id', 'category'])->chunk(200, function ($articles): void {
                foreach ($articles as $article) {
                    $name = trim((string) $article->category);
                    if ($name === '') {
                        continue;
                    }

                    $slug = Str::slug($name) ?: 'chuyen-muc-'.$article->id;
                    $categoryId = DB::table('article_categories')->where('slug', $slug)->value('id');
                    if (! $categoryId) {
                        $categoryId = DB::table('article_categories')->insertGetId([
                            'name' => mb_substr($name, 0, 160),
                            'slug' => mb_substr($slug, 0, 180),
                            'is_active' => true,
                            'sort_order' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('article_article_category')->insertOrIgnore([
                        'article_id' => $article->id,
                        'article_category_id' => $categoryId,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_article_category');
        Schema::dropIfExists('article_categories');
    }
};
