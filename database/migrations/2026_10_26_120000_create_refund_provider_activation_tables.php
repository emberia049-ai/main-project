<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('safepay_webhook_events', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->string('event_id')->unique();
            $table->string('event_type', 64)->index();
            $table->string('aggregator_id');
            $table->char('payload_sha256', 64);
            $table->longText('payload_ciphertext');
            $table->timestamp('signed_at');
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->string('processing_error', 255)->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('next_attempt_at')->nullable()->index();
        });

        Schema::create('refund_payment_bindings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('combined_order_id')->unique();
            $table->string('provider_account_reference');
            $table->string('payment_reference')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('binding_reference')->unique();
            $table->timestamp('created_at');
        });

        Schema::create('refund_payment_captures', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('combined_order_id')->unique();
            $table->string('provider_account_reference');
            $table->string('payment_reference')->unique();
            $table->string('capture_reference')->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->timestamp('verified_at');
            $table->timestamp('created_at');
        });

        Schema::create('refund_delivery_evidence', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id')->unique();
            $table->string('source', 64);
            $table->string('reference')->unique();
            $table->timestamp('verified_at');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        throw new LogicException('Provider evidence and webhook history must be preserved.');
    }
};
