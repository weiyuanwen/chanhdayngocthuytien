<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per customer, whichever Zalo account sends, so two accounts never message the same person twice.
        Schema::create('zalo_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('zalo_name')->nullable();
            $table->text('avatar_url')->nullable();
            $table->string('zalo_account_name')->nullable();
            $table->unsignedInteger('sent_count')->default(0);
            $table->timestamp('last_sent_at')->nullable()->index();
            $table->mediumText('last_sent_message')->nullable();
            $table->string('last_sent_message_key', 64)->nullable();
            $table->string('last_sent_attempt_id', 64)->nullable();
            $table->timestamp('blocked_at')->nullable()->index();
            $table->string('blocked_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zalo_contacts');
    }
};
