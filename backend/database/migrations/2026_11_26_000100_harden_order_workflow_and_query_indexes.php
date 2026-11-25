<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 32);
            $table->string('next_status', 32);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'created_at']);
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['status', 'created_at']);
        });
        Schema::table('articles', function (Blueprint $table): void {
            $table->index(['is_published', 'published_at', 'id'], 'articles_publication_idx');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_active', 'sort_order']);
        });
        Schema::table('consultation_requests', function (Blueprint $table): void {
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('consultation_requests', fn (Blueprint $table) => $table->dropIndex(['status', 'created_at']));
        Schema::table('products', fn (Blueprint $table) => $table->dropIndex(['is_active', 'sort_order']));
        Schema::table('articles', fn (Blueprint $table) => $table->dropIndex('articles_publication_idx'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropIndex(['status', 'created_at']));
        Schema::dropIfExists('order_status_events');
    }
};
