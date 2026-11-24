<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_seller_map')) {
            return;
        }

        Schema::table('product_seller_map', function (Blueprint $table) {
            if (!Schema::hasColumn('product_seller_map', 'margin_amount')) {
                $table->decimal('margin_amount', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('product_seller_map', 'margin_type')) {
                $table->string('margin_type', 20)->nullable();
            }
            if (!Schema::hasColumn('product_seller_map', 'commercial_discount')) {
                $table->decimal('commercial_discount', 8, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('product_seller_map')) {
            return;
        }

        Schema::table('product_seller_map', function (Blueprint $table) {
            foreach (['margin_amount', 'margin_type', 'commercial_discount'] as $column) {
                if (Schema::hasColumn('product_seller_map', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
