<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courier_payout_requests')) {
            return;
        }

        Schema::create('courier_payout_requests', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('delivery_boy_id')->index();
            $table->decimal('amount', 12, 2);
            $table->string('status', 24);
            $table->text('history');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_payout_requests');
    }
};
