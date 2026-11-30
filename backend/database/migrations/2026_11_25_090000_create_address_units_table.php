<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('address_units', function (Blueprint $table) {
            $table->string('level', 12);
            $table->string('code', 16);
            $table->string('name');
            $table->string('type', 60);
            $table->string('province_code', 16)->nullable();
            $table->string('district_code', 16)->nullable();
            $table->primary(['level', 'code']);
            $table->index(['level', 'province_code']);
            $table->index(['level', 'district_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('address_units');
    }
};
