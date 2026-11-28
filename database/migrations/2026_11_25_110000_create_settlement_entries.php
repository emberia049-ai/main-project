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
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('wallet_transaction_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('entry_type', 16);
            $table->timestamps();

            $table->index(['kind', 'payout_request_id']);
            $table->index('user_id');
            $table->index('wallet_id');
            // Intentional: no DB-level FK — legacy dumps use INT user/wallet IDs while greenfield installs use BIGINT.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_entries');
    }
};
