<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            $table->unsignedInteger('sent_count')->default(0)->after('last_message_label');
            $table->timestamp('last_sent_at')->nullable()->index()->after('sent_count');
            $table->string('last_sent_attempt_id')->nullable()->after('last_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            $table->dropIndex(['last_sent_at']);
            $table->dropColumn(['sent_count', 'last_sent_at', 'last_sent_attempt_id']);
        });
    }
};
