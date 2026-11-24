<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_refund_requests')) {
            return;
        }

        Schema::create('customer_refund_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('order_id')->index();
            $table->string('reason', 500);
            $table->text('note')->nullable();
            $table->string('status', 24);
            $table->text('history');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_refund_requests');
    }
};
