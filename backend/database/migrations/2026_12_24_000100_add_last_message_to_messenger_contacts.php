<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            // Approximate time of the last message, computed by the extension from Messenger's relative label at scan time.
            $table->timestamp('last_message_at')->nullable()->index()->after('last_seen_at');
            $table->string('last_message_label', 50)->nullable()->after('last_message_at');
        });
    }

    public function down(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            $table->dropIndex(['last_message_at']);
            $table->dropColumn(['last_message_at', 'last_message_label']);
        });
    }
};
