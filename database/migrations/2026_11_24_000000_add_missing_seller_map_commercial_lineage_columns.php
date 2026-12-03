<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_seller_map')) {
            Schema::table('product_seller_map', function (Blueprint $table) {
                if (!Schema::hasColumn('product_seller_map', 'lineage_depth')) {
                    $table->unsignedTinyInteger('lineage_depth')->default(0);
                }
                if (!Schema::hasColumn('product_seller_map', 'store_partner_id')) {
                    $table->unsignedBigInteger('store_partner_id')->nullable()->index();
                }
            });
        }

        if (Schema::hasTable('order_details')) {
            Schema::table('order_details', function (Blueprint $table) {
                if (!Schema::hasColumn('order_details', 'lineage_depth')) {
                    $table->unsignedTinyInteger('lineage_depth')->nullable();
                }
                if (!Schema::hasColumn('order_details', 'store_partner_id')) {
                    $table->unsignedBigInteger('store_partner_id')->nullable()->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_seller_map')) {
            Schema::table('product_seller_map', function (Blueprint $table) {
                foreach (['lineage_depth', 'store_partner_id'] as $column) {
                    if (Schema::hasColumn('product_seller_map', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('order_details')) {
            Schema::table('order_details', function (Blueprint $table) {
                foreach (['lineage_depth', 'store_partner_id'] as $column) {
                    if (Schema::hasColumn('order_details', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
