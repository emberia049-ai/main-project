<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('wallet_payment_attempts')) {
            Schema::create('wallet_payment_attempts', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('wallet_id');
                $table->unsignedBigInteger('combined_order_id')->unique();
                $table->string('idempotency_key', 120)->unique();
                $table->unsignedBigInteger('amount_minor');
                $table->char('currency', 3);
                $table->string('state', 24);
                $table->text('response_json');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        throw new LogicException('Wallet payment attempt history must be preserved.');
    }
};
