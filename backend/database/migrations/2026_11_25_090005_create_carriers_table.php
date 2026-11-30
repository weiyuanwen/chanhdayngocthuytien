<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('orders', fn (Blueprint $table) => $table->foreignId('carrier_id')->nullable()->constrained());

        $names = DB::table('orders')->whereNotNull('carrier')->where('carrier', '<>', '')
            ->groupBy('carrier')->pluck('carrier');

        foreach ($names as $name) {
            $id = DB::table('carriers')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('orders')->where('carrier', $name)->update(['carrier_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('carrier_id'));
        Schema::dropIfExists('carriers');
    }
};
