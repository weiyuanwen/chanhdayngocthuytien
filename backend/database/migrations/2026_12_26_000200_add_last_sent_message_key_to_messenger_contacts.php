<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            // SHA-256 of the text and image, computed by the extension: tells whether a new message equals the last one.
            $table->string('last_sent_message_key', 64)->nullable()->after('last_sent_message');
        });
    }

    public function down(): void
    {
        Schema::table('messenger_contacts', function (Blueprint $table) {
            $table->dropColumn('last_sent_message_key');
        });
    }
};
