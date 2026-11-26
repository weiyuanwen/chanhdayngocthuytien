<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 24)->default('public');
            $table->string('path')->unique();
            $table->string('filename');
            $table->string('mime_type', 64);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64)->unique();
            $table->string('alt_text')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
        });
        Schema::create('content_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('source_path', 255)->unique();
            $table->string('destination_path', 255);
            $table->string('reason', 60)->default('slug_change');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('storefront_publication_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 24)->default('pending');
            $table->string('request_id', 64)->unique();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('candidate_path')->nullable();
            $table->char('candidate_sha256', 64)->nullable();
            $table->text('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_publication_jobs');
        Schema::dropIfExists('content_redirects');
        Schema::dropIfExists('media_assets');
    }
};
