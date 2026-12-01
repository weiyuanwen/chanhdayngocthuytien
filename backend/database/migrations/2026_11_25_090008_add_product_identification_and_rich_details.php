<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 64)->nullable()->unique();
            $table->string('brand_name', 120)->nullable();
            $table->string('brand_url', 500)->nullable();
            $table->string('category_url', 500)->nullable();
            $table->longText('details_html')->nullable();
        });

        DB::table('products')
            ->whereIn('slug', ['chanh-day-ntt-one', 'chanh-day-ntt-gold', 'chanh-day-summit', 'chanh-day-dai-nong-1'])
            ->update([
                'brand_name' => 'Ngọc Thuỷ Tiên',
                'brand_url' => 'https://chanhdayngocthuytien.vn/thuong-hieu/ngoc-thuy-tien/',
                'category_url' => 'https://chanhdayngocthuytien.vn/san-pham/',
            ]);

        DB::table('products')->where('slug', 'chanh-day-dai-nong-1')->update([
            'sku' => 'NT-03',
            'details_html' => file_get_contents(database_path('data/dai-nong-1-details.html')),
        ]);
        DB::table('products')->where('slug', 'chanh-day-dai-nong-1')->whereNull('plants_per_box')->update(['plants_per_box' => 102]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'brand_name', 'brand_url', 'category_url', 'details_html']);
        });
    }
};
