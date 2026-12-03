<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Preserve installed addon tables and historical records for separate review.
        if (Schema::hasTable('refund_requests')) { return; }
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('order_detail_id')->unique();
            $table->unsignedBigInteger('seller_id')->index();
            $table->unsignedInteger('requested_quantity')->default(1);
            $table->string('reason_code', 40)->default('other');
            $table->text('reason');
            $table->decimal('refund_amount', 19, 2);
            $table->unsignedTinyInteger('seller_approval')->default(0);
            $table->unsignedTinyInteger('admin_approval')->default(0);
            $table->unsignedTinyInteger('admin_seen')->default(0);
            $table->unsignedTinyInteger('refund_status')->default(0);
            $table->text('reject_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('Refund history must not be dropped automatically; use a reviewed retention/migration procedure.');
    }
};
