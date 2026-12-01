<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagespeed_measurements', function (Blueprint $table) {
            $table->id();
            $table->text('url');
            $table->string('device', 7);
            $table->unsignedTinyInteger('score');
            $table->timestamp('measured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagespeed_measurements');
    }
};
