<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->string('code', 2)->primary();
            $table->string('label');
        });
        Schema::create('districts', function (Blueprint $table) {
            $table->string('code', 3)->primary();
            $table->string('label');
            $table->string('province_code', 2)->index();
            $table->foreign('province_code')->references('code')->on('provinces');
        });
        Schema::create('wards', function (Blueprint $table) {
            $table->string('code', 5)->primary();
            $table->string('label');
            $table->string('district_code', 3)->index();
            $table->foreign('district_code')->references('code')->on('districts');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wards');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('provinces');
    }
};
