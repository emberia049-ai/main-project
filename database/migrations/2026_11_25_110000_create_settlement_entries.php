<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settlement_entries')) {
            return;
        }

        Schema::create('settlement_entries', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->bigIncrements('id');
            $table->string('reference', 80)->unique();
            $table->string('kind', 32);
            $table->unsignedBigInteger('payout_request_id');
            $table->integer('user_id');
            $table->integer('wallet_id');
            $table->unsignedBigInteger('wallet_transaction_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('entry_type', 16);
            $table->timestamps();

            $table->index(['kind', 'payout_request_id']);
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('wallet_id')->references('id')->on('wallets');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_entries');
    }
};
