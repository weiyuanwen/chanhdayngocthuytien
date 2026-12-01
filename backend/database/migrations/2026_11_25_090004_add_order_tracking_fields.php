<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->date('delivery_date')->nullable();
            $table->date('closed_date')->nullable();
            $table->string('province_code', 16)->nullable()->index();
            $table->string('district_code', 16)->nullable()->index();
            $table->string('carrier')->nullable()->index();
            $table->string('salesperson')->nullable()->index();
            $table->string('channel', 40)->nullable()->index();
            $table->string('customer_type', 32)->nullable()->index();
            $table->unsignedBigInteger('deposit')->nullable();
            $table->text('deposit_note')->nullable();
            $table->char('import_key', 64)->nullable()->unique();
            $table->json('import_values')->nullable();
            $table->index(['status', 'delivery_date']);
            $table->index('delivery_date');
            $table->index('closed_date');
            $table->index('phone');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('customer_type', 32)->nullable()->index();
            $table->string('province_code', 16)->nullable()->index();
            $table->string('district_code', 16)->nullable()->index();
            $table->string('acquisition_channel', 40)->nullable()->index();
        });

        Schema::table('order_items', fn (Blueprint $table) => $table->decimal('quantity', 12, 2)->change());
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            foreach (['province_code', 'district_code', 'carrier', 'salesperson', 'channel', 'customer_type', 'delivery_date', 'closed_date', 'phone'] as $column) {
                $table->dropIndex([$column]);
            }
            $table->dropIndex(['status', 'delivery_date']);
            $table->dropUnique(['import_key']);
            $table->dropColumn(['delivery_date', 'closed_date', 'province_code', 'district_code', 'carrier', 'salesperson', 'channel', 'customer_type', 'deposit', 'deposit_note', 'import_key', 'import_values']);
        });

        Schema::table('customers', function (Blueprint $table) {
            foreach (['customer_type', 'province_code', 'district_code', 'acquisition_channel'] as $column) {
                $table->dropIndex([$column]);
                $table->dropColumn($column);
            }
        });

        // Keep decimal quantities so rolling back metadata cannot round existing order lines.
    }
};
