<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_earning_operations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_detail_id');
            $table->unsignedBigInteger('beneficiary_user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->string('kind', 32);
            $table->decimal('amount_minor', 20, 0);
            $table->string('currency', 3)->default('PKR');
            $table->unsignedBigInteger('triggered_by_user_id');
            $table->string('reference', 160)->unique();
            $table->timestamps();

            $table->unique(
                ['order_detail_id', 'beneficiary_user_id', 'kind'],
                'delivery_earning_once'
            );
            $table->index(['order_id', 'order_detail_id']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Delivery earning history is append-preserved and must not be dropped automatically.');
    }
};
