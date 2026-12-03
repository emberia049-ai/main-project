<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_case_progress',function(Blueprint $t) {
            $t->engine='InnoDB'; $t->bigIncrements('id'); $t->unsignedBigInteger('ticket_id')->unique();
            $t->unsignedBigInteger('owner_id'); $t->dateTime('next_update_at')->nullable()->index();
            $t->dateTime('escalated_at')->nullable(); $t->text('escalation_reason')->nullable(); $t->timestamps();
        });
        Schema::create('support_case_events',function(Blueprint $t) {
            $t->engine='InnoDB'; $t->bigIncrements('id'); $t->unsignedBigInteger('ticket_id')->index();
            $t->unsignedBigInteger('actor_id'); $t->string('action',32); $t->text('reason');
            $t->text('before_state'); $t->text('after_state'); $t->dateTime('created_at');
        });
    }
    public function down(): void { throw new LogicException('Preserve support ownership and escalation history.'); }
};
