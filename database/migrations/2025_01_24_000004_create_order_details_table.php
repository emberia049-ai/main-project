<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id');
            $table->string('payment_status', 126)->default('unpaid');
            $table->string('bighouz_payment_status', 144)->default('pending');
            $table->integer('bighouz_payment_manual')->default(0);
            $table->string('customer_payment_status', 126)->default('unpaid');
            $table->string('delivery_status', 20)->default('pending');
            $table->text('item_skin')->nullable();
            $table->text('item_enc_skin')->nullable();
            $table->unsignedInteger('seller_id')->nullable();
            $table->unsignedInteger('source_seller_id')->nullable();
            $table->unsignedInteger('product_id');
            $table->text('admin_profit_per')->nullable();
            $table->text('admin_profit_amount')->nullable();
            $table->text('seller_profit_per')->nullable();
            $table->text('seller_profit_amount')->nullable();
            $table->text('source_seller_profit_per')->nullable();
            $table->text('source_seller_profit_amount')->nullable();
            $table->double('price', 20, 2)->nullable();
            $table->integer('quantity')->nullable();
            $table->double('tax', 20, 2)->default(0.00);
            $table->decimal('per_tax', 12, 2)->nullable();
            $table->string('tax_type', 144)->nullable();
            $table->decimal('discount', 12, 2)->nullable();
            $table->string('per_discount', 144)->nullable();
            $table->string('discount_type', 144)->nullable();
            $table->double('shipping_cost', 20, 2)->default(0.00);
            $table->string('shipping_type', 255)->nullable();
            $table->string('shipping_time', 144)->nullable();
            $table->string('delivery_time', 144)->nullable();
            $table->longText('variation')->nullable();
            $table->unsignedInteger('pickup_point_id')->nullable();
            $table->string('product_referral_code', 255)->nullable();
            $table->double('earn_point', 25, 2)->default(0.00);
            $table->tinyInteger('wallet_processed')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
