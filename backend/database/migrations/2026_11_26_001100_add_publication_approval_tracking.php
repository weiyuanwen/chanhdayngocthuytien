<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('storefront_publication_jobs', function (Blueprint $table) {
            $table->char('previous_sha256', 64)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('allow_removals')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('storefront_publication_jobs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['previous_sha256', 'approved_at', 'allow_removals']);
        });
    }
};
