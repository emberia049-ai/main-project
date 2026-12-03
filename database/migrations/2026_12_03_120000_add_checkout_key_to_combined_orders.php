<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('combined_orders') || Schema::hasColumn('combined_orders', 'checkout_key')) {
            return;
        }

        Schema::table('combined_orders', function (Blueprint $table): void {
            $table->uuid('checkout_key')->nullable()->unique();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('combined_orders', 'checkout_key')) {
            Schema::table('combined_orders', function (Blueprint $table): void {
                $table->dropUnique(['checkout_key']);
                $table->dropColumn('checkout_key');
            });
        }
    }
};
