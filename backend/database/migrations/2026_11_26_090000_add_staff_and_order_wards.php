<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('staff_member_id')->nullable()->constrained();
            $table->string('ward_code', 16)->nullable()->index();
        });
        Schema::table('customers', fn (Blueprint $table) => $table->string('ward_code', 16)->nullable()->index());

        $names = DB::table('orders')->whereNotNull('salesperson')->where('salesperson', '<>', '')
            ->groupBy('salesperson')->pluck('salesperson');
        foreach ($names as $name) {
            $id = DB::table('staff_members')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('orders')->where('salesperson', $name)->update(['staff_member_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['ward_code']);
            $table->dropColumn('ward_code');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('staff_member_id');
            $table->dropIndex(['ward_code']);
            $table->dropColumn('ward_code');
        });
        Schema::dropIfExists('staff_members');
    }
};
