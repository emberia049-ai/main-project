<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('combined_orders', 'status')) {
            Schema::table('combined_orders', function (Blueprint $table) {
                $table->text('status')->nullable()->after('shipping_address');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('combined_orders', 'status')) {
            Schema::table('combined_orders', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};
