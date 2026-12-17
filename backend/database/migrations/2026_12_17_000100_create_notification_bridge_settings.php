<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_bridge_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('app_id')->nullable();
            $table->string('app_key')->nullable();
            $table->string('cluster')->nullable();
            $table->text('secrets')->nullable();
            $table->timestamps();
        });
        Schema::create('website_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('event');
            $table->unsignedBigInteger('record_id');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamps();
            $table->unique(['event', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_notifications');
        Schema::dropIfExists('notification_bridge_settings');
    }
};
