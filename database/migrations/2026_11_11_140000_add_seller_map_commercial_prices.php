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
                if (!Schema::hasColumn('product_seller_map', 'parent_map_id')) {
                    $table->unsignedBigInteger('parent_map_id')->nullable()->index();
                }
                if (!Schema::hasColumn('product_seller_map', 'upstream_merchandise_paisa')) {
                    $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
                }
                if (!Schema::hasColumn('product_seller_map', 'store_merchandise_paisa')) {
                    $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
                }
                if (!Schema::hasColumn('product_seller_map', 'commercial_stock')) {
                    $table->unsignedInteger('commercial_stock')->nullable();
                }
                if (!Schema::hasColumn('product_seller_map', 'est_shipping_days')) {
                    $table->unsignedSmallInteger('est_shipping_days')->nullable();
                }
                if (!Schema::hasColumn('product_seller_map', 'is_live')) {
                    $table->boolean('is_live')->default(true);
                }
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
                if (!Schema::hasColumn('order_details', 'seller_map_id')) {
                    $table->unsignedBigInteger('seller_map_id')->nullable()->index();
                }
                if (!Schema::hasColumn('order_details', 'parent_map_id')) {
                    $table->unsignedBigInteger('parent_map_id')->nullable();
                }
                if (!Schema::hasColumn('order_details', 'upstream_merchandise_paisa')) {
                    $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
                }
                if (!Schema::hasColumn('order_details', 'store_merchandise_paisa')) {
                    $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
                }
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
                foreach (['parent_map_id', 'upstream_merchandise_paisa', 'store_merchandise_paisa', 'commercial_stock', 'est_shipping_days', 'is_live', 'lineage_depth', 'store_partner_id'] as $column) {
                    if (Schema::hasColumn('product_seller_map', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('order_details')) {
            Schema::table('order_details', function (Blueprint $table) {
                foreach (['seller_map_id', 'parent_map_id', 'upstream_merchandise_paisa', 'store_merchandise_paisa', 'lineage_depth', 'store_partner_id'] as $column) {
                    if (Schema::hasColumn('order_details', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
