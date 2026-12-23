<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messenger_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('facebook_account_name');
            $table->string('conversation_id', 32);
            $table->string('contact_name');
            $table->string('conversation_url');
            $table->string('phone', 30)->nullable()->index();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['facebook_account_name', 'conversation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_contacts');
    }
};
