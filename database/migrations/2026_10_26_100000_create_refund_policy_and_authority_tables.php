<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('refund_requests')) {
            Schema::table('refund_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('refund_requests', 'requested_quantity')) {
                    $table->unsignedInteger('requested_quantity')->default(1);
                }
                if (!Schema::hasColumn('refund_requests', 'reason_code')) {
                    $table->string('reason_code', 40)->default('other');
                }
            });
        }

        if (!Schema::hasTable('refund_allocation_snapshots')) {
            Schema::create('refund_allocation_snapshots', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_detail_id')->unique();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('seller_id');
                $table->unsignedInteger('quantity');
                $table->unsignedBigInteger('gross_minor');
                $table->unsignedBigInteger('discount_minor');
                $table->unsignedBigInteger('tax_minor');
                $table->unsignedBigInteger('shipping_minor');
                $table->unsignedBigInteger('net_minor');
                $table->json('unit_net_minor');
                $table->char('currency', 3);
                $table->unsignedTinyInteger('currency_exponent');
                $table->string('policy_reference');
                $table->string('payment_reference');
                $table->string('capture_reference');
                $table->string('delivery_reference');
                $table->string('allocation_reference')->unique();
                $table->timestamp('eligible_until');
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('refund_authorizations')) {
            Schema::create('refund_authorizations', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id')->index();
                $table->unsignedBigInteger('actor_id');
                $table->string('authority', 32);
                $table->string('decision', 16);
                $table->string('decision_reference', 120)->unique();
                $table->text('reason');
                $table->timestamp('created_at');
                $table->unique(['refund_operation_id', 'authority'], 'refund_authority_once');
            });
        }
    }

    public function down(): void
    {
        throw new LogicException('Refund policy, allocation, and authority history must be preserved.');
    }
};
