<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_details') && !Schema::hasColumn('order_details', 'commission_unconfigured')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->boolean('commission_unconfigured')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_details') && Schema::hasColumn('order_details', 'commission_unconfigured')) {
            Schema::table('order_details', function (Blueprint $table) {
                $table->dropColumn('commission_unconfigured');
            });
        }
    }
};
