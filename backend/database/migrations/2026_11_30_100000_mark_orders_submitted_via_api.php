<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('submitted_via_order_api')->default(false);
        });

        DB::table('orders')
            ->whereNull('import_key')
            ->where(fn ($query) => $query->whereNotNull('request_id')->orWhere('channel', 'website'))
            ->update(['submitted_via_order_api' => true, 'channel' => 'website']);
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('submitted_via_order_api'));
    }
};
