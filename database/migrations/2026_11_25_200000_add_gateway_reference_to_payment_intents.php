<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Gateway confirmation is idempotent by row lock, which InnoDB provides
        // and MyISAM silently ignores. Match the settlement_entries convention.
        if (Schema::hasTable('payment_intents')) {
            Schema::table('payment_intents', function (Blueprint $table) {
                $table->engine('InnoDB');
            });

            if (!Schema::hasColumn('payment_intents', 'gateway')) {
                Schema::table('payment_intents', function (Blueprint $table) {
                    $table->string('gateway', 32)->nullable()->after('method');
                    $table->string('gateway_reference', 191)->nullable()->after('gateway');
                    $table->unique('gateway_reference');
                });
            }
        }

        if (!Schema::hasTable('payment_gateway_events')) {
            Schema::create('payment_gateway_events', function (Blueprint $table) {
                $table->engine('InnoDB');
                $table->bigIncrements('id');
                $table->string('gateway', 32);
                $table->string('event_id', 191);
                $table->string('status', 24);
                $table->string('payload_sha256', 64);
                $table->timestamps();

                $table->unique(['gateway', 'event_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_events');

        if (Schema::hasTable('payment_intents') && Schema::hasColumn('payment_intents', 'gateway')) {
            Schema::table('payment_intents', function (Blueprint $table) {
                $table->dropUnique(['gateway_reference']);
                $table->dropColumn(['gateway', 'gateway_reference']);
            });
        }
    }
};
