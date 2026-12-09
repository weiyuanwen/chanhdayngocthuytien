<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('customers')->whereNull('phone')->orWhereRaw("TRIM(phone) = ''")
                ->update(['customer_type' => 'walk_in']);

            DB::table('orders')->whereNull('phone')->orWhereRaw("TRIM(phone) = ''")
                ->update(['customer_type' => 'walk_in']);
        });
    }

    public function down(): void
    {
        // The previous categories cannot be reconstructed safely.
    }
};
