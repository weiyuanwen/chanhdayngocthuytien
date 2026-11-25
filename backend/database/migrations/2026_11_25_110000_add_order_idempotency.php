<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('request_id')->nullable()->unique();
            $table->string('request_hash', 64)->nullable();
        });
    }
    public function down(): void {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['request_id']);
            $table->dropColumn(['request_id','request_hash']);
        });
    }
};
