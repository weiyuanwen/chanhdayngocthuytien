<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('deliverer_id')->nullable()->constrained('staff_members');
            // The carrier text as it was before orders:normalize-carriers split it.
            $table->string('carrier_raw')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deliverer_id');
            $table->dropColumn('carrier_raw');
        });
    }
};
