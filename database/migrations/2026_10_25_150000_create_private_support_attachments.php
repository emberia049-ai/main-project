<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_attachments', function (Blueprint $t) {
            $t->engine = 'InnoDB'; $t->bigIncrements('id');
            $t->unsignedBigInteger('ticket_id')->index(); $t->unsignedBigInteger('ticket_reply_id')->nullable()->index();
            $t->unsignedBigInteger('user_id'); $t->string('storage_key')->unique(); $t->string('name');
            $t->string('mime'); $t->unsignedBigInteger('size'); $t->char('sha256', 64); $t->timestamps();
        });
    }
    public function down(): void { throw new LogicException('Preserve private support evidence; use a reviewed retention procedure.'); }
};
