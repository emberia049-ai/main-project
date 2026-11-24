<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courier_cod_remittances')) {
            return;
        }

        Schema::create('courier_cod_remittances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collection_id');
            $table->unsignedBigInteger('admin_user_id');
            $table->decimal('amount', 19, 2);
            $table->string('reference', 160);
            $table->timestamps();

            $table->unique('collection_id');
            $table->unique('reference');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Courier cash remittances are append-preserved and must not be dropped automatically.');
    }
};
