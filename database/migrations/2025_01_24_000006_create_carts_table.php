<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->unsignedInteger('id')->autoIncrement();
            $table->integer('quantity')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('owner_id')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->string('temp_user_id', 255)->nullable();
            $table->text('skin_code')->nullable();
            $table->unsignedInteger('address_id')->nullable();
            $table->unsignedInteger('product_id')->nullable();
            $table->text('variation')->nullable();
            $table->double('price', 20, 2)->nullable();
            $table->tinyInteger('checked')->default(0);
            $table->double('tax', 20, 2)->nullable();
            $table->double('shipping_cost', 20, 2)->nullable();
            $table->string('shipping_type', 30)->nullable();
            $table->unsignedInteger('pickup_point')->nullable();
            $table->unsignedInteger('carrier_id')->nullable();
            $table->double('discount', 10, 2)->nullable();
            $table->string('product_referral_code', 255)->nullable();
            $table->string('coupon_code', 255)->nullable();
            $table->tinyInteger('coupon_applied')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent();
            $table->unsignedInteger('payment_method_id')->nullable();
            $table->text('transfer_payment_detail')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
