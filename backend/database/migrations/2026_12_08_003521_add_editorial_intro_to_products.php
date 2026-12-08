<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->text('editorial_intro')->nullable();
        });

        $content = json_decode(file_get_contents(database_path('data/ntt-one-editorial.json')), true, flags: JSON_THROW_ON_ERROR);
        $product = DB::table('products')->where('slug', 'chanh-day-ntt-one')->whereNull('deleted_at');

        (clone $product)->update(['editorial_intro' => $content['intro']]);
        $product->whereNull('details_html')->update(['details_html' => $content['html']]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('editorial_intro');
        });
    }
};
