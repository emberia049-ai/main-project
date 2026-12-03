<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('combined_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('payment_status', 120)->default('unpaid');
            $table->string('bighouz_payment_status', 144)->default('pending');
            $table->integer('bighouz_payment_manual')->default(0);
            $table->string('customer_payment_status', 126)->default('unpaid');
            $table->text('status')->nullable();
            $table->text('shipping_address')->nullable();
            $table->double('grand_total', 20, 2)->default(0.00);
            $table->decimal('product_tax', 12, 2)->default(0.00);
            $table->string('shipping_method', 11)->nullable(false);
            $table->decimal('shipping_method_discount', 10, 2);
            $table->float('total_discount')->nullable();
            $table->text('payment_receipts')->nullable();
            $table->text('payment_transfer_method')->nullable();
            $table->string('payment_method_slug', 11)->nullable();
            $table->text('payment_method_info')->nullable();
            $table->text('payment_bank')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combined_orders');
    }
};
