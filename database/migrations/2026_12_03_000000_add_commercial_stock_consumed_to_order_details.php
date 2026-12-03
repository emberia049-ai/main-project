<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_details') && !Schema::hasColumn('order_details', 'commercial_stock_consumed')) {
            Schema::table('order_details', function (Blueprint $table): void {
                $table->boolean('commercial_stock_consumed')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_details') && Schema::hasColumn('order_details', 'commercial_stock_consumed')) {
            Schema::table('order_details', function (Blueprint $table): void {
                $table->dropColumn('commercial_stock_consumed');
            });
        }
    }
};
