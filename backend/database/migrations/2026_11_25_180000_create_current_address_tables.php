<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Two-tier Vietnamese administrative hierarchy after 1 July 2025.
        // Preserve old provinces/districts/wards for legacy-order compatibility.
        Schema::create('current_provinces', function (Blueprint $table) {
            $table->string('code', 2)->primary();
            $table->string('label');
        });
        Schema::create('current_wards', function (Blueprint $table) {
            $table->string('code', 5)->primary();
            $table->string('label');
            $table->string('province_code', 2)->index();
            $table->foreign('province_code')->references('code')->on('current_provinces');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('current_wards');
        Schema::dropIfExists('current_provinces');
    }
};
