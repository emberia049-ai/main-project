<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('combined_order_id')->nullable();
            $table->string('payment_status', 126)->default('unpaid');
            $table->string('bighouz_payment_status', 144)->default('pending');
            $table->integer('bighouz_payment_manual')->default(0);
            $table->string('customer_payment_status', 126)->default('unpaid');
            $table->string('delivery_status', 20)->default('pending');
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('guest_id')->nullable();
            $table->unsignedInteger('seller_id')->nullable();
            $table->longText('shipping_address')->nullable();
            $table->longText('additional_info')->nullable();
            $table->string('shipping_type', 50)->nullable(false);
            $table->string('order_from', 20)->default('web');
            $table->integer('pickup_point_id')->default(0);
            $table->unsignedInteger('carrier_id')->nullable();
            $table->string('payment_type', 20)->nullable();
            $table->longText('payment_details')->nullable();
            $table->double('grand_total', 20, 2)->nullable();
            $table->string('shipping_method', 11)->default('cost');
            $table->decimal('shipping_method_discount', 10, 2);
            $table->double('coupon_discount', 20, 2)->default(0.00);
            $table->mediumText('code')->nullable();
            $table->string('tracking_code', 255)->nullable();
            $table->integer('date')->nullable(false);
            $table->integer('viewed')->default(0);
            $table->integer('delivery_viewed')->default(1);
            $table->integer('payment_status_viewed')->default(1);
            $table->integer('commission_calculated')->default(0);
            $table->tinyInteger('notified')->default(0);
            $table->timestamp('delivered_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
