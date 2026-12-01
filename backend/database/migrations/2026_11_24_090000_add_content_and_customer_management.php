<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->unique();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_product', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['customer_id', 'product_id']);
        });

        Schema::create('customer_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->dateTime('called_at');
            $table->string('outcome');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', fn (Blueprint $table) => $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete());
        Schema::table('articles', fn (Blueprint $table) => $table->json('content_blocks')->nullable());

        DB::table('orders')->orderByDesc('id')->chunk(500, function ($orders): void {
            foreach ($orders as $order) {
                $phone = App\Models\Customer::normalizePhone($order->phone);
                if ($phone === '') {
                    continue;
                }

                $customer = App\Models\Customer::firstOrCreate(['phone' => $phone], [
                    'name' => $order->customer_name,
                    'address' => $order->address,
                ]);
                DB::table('orders')->where('id', $order->id)->update(['customer_id' => $customer->id]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('content_blocks'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
        Schema::dropIfExists('customer_calls');
        Schema::dropIfExists('customer_product');
        Schema::dropIfExists('customers');
    }
};
