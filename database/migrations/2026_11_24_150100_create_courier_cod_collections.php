<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courier_cod_collections')) {
            return;
        }

        Schema::create('courier_cod_collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('delivery_boy_id');
            $table->decimal('amount', 19, 2);
            $table->string('reference', 160)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Courier cash collections are append-preserved and must not be dropped automatically.');
    }
};
