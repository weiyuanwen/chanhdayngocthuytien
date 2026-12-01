<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('social_title', 120)->nullable();
            $table->string('social_description', 320)->nullable();
            $table->string('social_image_path')->nullable();
            $table->string('social_image_alt')->nullable();
            $table->boolean('allow_indexing')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn([
            'seo_title', 'seo_description', 'social_title', 'social_description',
            'social_image_path', 'social_image_alt', 'allow_indexing',
        ]));
    }
};
