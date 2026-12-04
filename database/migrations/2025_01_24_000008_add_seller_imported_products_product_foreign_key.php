<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('seller_imported_products') || !Schema::hasTable('products')) {
            throw new RuntimeException('Cannot add seller imported product integrity constraint before both tables exist.');
        }

        if (DB::getDriverName() === 'mysql') {
            $engine = DB::selectOne(
                'SELECT ENGINE FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
                ['seller_imported_products']
            )->ENGINE ?? null;

            // Preserve legacy MyISAM behavior; it cannot enforce foreign keys.
            if (strtoupper((string) $engine) !== 'INNODB') {
                return;
            }

            $existing = DB::selectOne(
                "SELECT 1 AS present FROM information_schema.key_column_usage
                 WHERE table_schema = DATABASE() AND table_name = 'seller_imported_products'
                   AND column_name = 'product_id' AND referenced_table_name = 'products'"
            );

            if ($existing !== null) {
                return;
            }
        } elseif (DB::getDriverName() === 'sqlite') {
            foreach (DB::select('PRAGMA foreign_key_list("seller_imported_products")') as $foreignKey) {
                if ($foreignKey->table === 'products' && $foreignKey->from === 'product_id') {
                    return;
                }
            }
        }

        Schema::table('seller_imported_products', function (Blueprint $table): void {
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        // Preserve a pre-existing relationship; rollback cannot distinguish it
        // from a constraint created by this migration.
    }
};
