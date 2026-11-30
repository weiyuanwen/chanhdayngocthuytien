<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('consultation_requests', function (Blueprint $table) {
            $table->uuid('request_id')->nullable()->unique();
            $table->string('request_hash', 64)->nullable();
            $table->index(['status', 'created_at'], 'consultations_status_created_idx');
        });
    }
    public function down(): void {
        Schema::table('consultation_requests', function (Blueprint $table) {
            $table->dropIndex('consultations_status_created_idx');
            $table->dropUnique(['request_id']);
            $table->dropColumn(['request_id', 'request_hash']);
        });
    }
};
