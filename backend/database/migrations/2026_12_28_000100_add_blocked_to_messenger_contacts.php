<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            // Set by the extension when Messenger offers no way to message the contact; the reason is the text it showed.
            $table->timestamp('blocked_at')->nullable()->index()->after('last_sent_attempt_id');
            $table->string('blocked_reason')->nullable()->after('blocked_at');
        });
    }

    public function down(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            $table->dropIndex(['blocked_at']);
            $table->dropColumn(['blocked_at', 'blocked_reason']);
        });
    }
};
