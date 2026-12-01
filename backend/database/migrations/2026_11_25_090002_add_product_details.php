<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('details')->nullable();
            $table->text('growing_notes')->nullable();
            $table->unsignedSmallInteger('plants_per_box')->nullable();
            $table->unsignedBigInteger('reference_price')->nullable();
            $table->string('source_url')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('social_image_path')->nullable();
            $table->string('image_alt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn([
            'details', 'growing_notes', 'plants_per_box', 'reference_price',
            'source_url', 'cover_path', 'social_image_path', 'image_alt',
        ]));
    }
};
