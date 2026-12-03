<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('refund_entitlements', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('order_detail_id')->unique();
            $t->unsignedBigInteger('order_id')->index();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('seller_id');
            $t->char('currency', 3);
            $t->unsignedTinyInteger('currency_exponent');
            $t->unsignedBigInteger('net_minor');
            $t->string('payment_reference');
            $t->string('allocation_reference');
            $t->string('policy_reference');
            $t->string('eligibility_reference');
            $t->timestamp('eligible_until')->nullable();
            $t->timestamp('verified_at');
            $t->timestamps();
        });
        Schema::create('refund_operations', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('refund_entitlement_id')->index();
            $t->unsignedBigInteger('refund_request_id')->nullable()->unique();
            $t->string('operation_key', 120)->unique();
            $t->string('kind', 20);
            $t->unsignedBigInteger('amount_minor');
            $t->string('state', 32);
            $t->string('owner_reference')->nullable();
            $t->timestamps();
        });
        Schema::create('refund_operation_events', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('refund_operation_id')->index();
            $t->string('event_key', 120)->unique();
            $t->string('from_state', 32)->nullable();
            $t->string('to_state', 32);
            $t->string('evidence_reference');
            $t->timestamp('created_at');
        });
        // Populated only by separately authorized, verified funding/provider adapters; no HTTP writer.
        Schema::create('refund_funding_evidence', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('refund_operation_id')->unique();
            $t->unsignedBigInteger('seller_id');
            $t->unsignedBigInteger('amount_minor');
            $t->char('currency', 3);
            $t->string('reference')->unique();
            $t->timestamp('verified_at');
        });
        Schema::create('refund_execution_evidence', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('refund_operation_id')->index();
            $t->unsignedBigInteger('amount_minor');
            $t->char('currency', 3);
            $t->string('provider_account_reference');
            $t->string('provider_operation_reference');
            $t->string('payment_reference');
            $t->string('outcome', 20);
            $t->string('reference')->unique();
            $t->timestamp('verified_at');
        });
        Schema::create('refund_submission_evidence', function (Blueprint $t) {
            $t->engine = 'InnoDB';
            $t->bigIncrements('id');
            $t->unsignedBigInteger('refund_operation_id')->unique();
            $t->unsignedBigInteger('amount_minor');
            $t->char('currency', 3);
            $t->string('provider_account_reference');
            $t->string('provider_operation_reference');
            $t->string('payment_reference');
            $t->string('reference')->unique();
            $t->timestamp('authorized_at');
            $t->unique(['provider_account_reference', 'provider_operation_reference'], 'refund_original_attempt_unique');
        });
    }

    public function down(): void
    {
        throw new LogicException('Do not automatically drop refund allowances or operation history.');
    }
};
