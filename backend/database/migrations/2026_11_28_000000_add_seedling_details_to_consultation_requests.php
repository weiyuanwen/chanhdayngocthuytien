<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultation_requests', function (Blueprint $table): void {
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('province', 40)->nullable();
            $table->unsignedInteger('box_quantity')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('consultation_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn(['province', 'box_quantity']);
        });
    }
};
