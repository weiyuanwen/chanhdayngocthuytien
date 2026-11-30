<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('storefront_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16);
            $table->string('slug');
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_url')->nullable();
            $table->json('source_metadata')->nullable();
            $table->boolean('is_published')->default(true);
            $table->unique(['kind','slug']);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('storefront_entries'); }
};
