<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'assign_delivery_boy')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('assign_delivery_boy')->nullable();
            });
        }

        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'delivery_history_date')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('delivery_history_date')->nullable();
            });
        }

        if (!Schema::hasTable('delivery_histories')) {
            Schema::create('delivery_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('delivery_boy_id')->nullable();
                $table->string('delivery_status')->nullable();
                $table->string('payment_type')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Courier assignment history is append-preserved and must not be dropped automatically.');
    }
};
