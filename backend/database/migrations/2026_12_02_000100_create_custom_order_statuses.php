<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_order_statuses', function (Blueprint $table): void {
            $table->string('code', 32)->primary();
            $table->string('label', 80);
        });

        DB::table('custom_order_statuses')->insert(['code' => 'customer_cancelled', 'label' => 'KHÁCH HỦY']);
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_order_statuses');
    }
};
