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
        Schema::table('carts', function (Blueprint $table) {
            // Add skin_code column if it doesn't exist
            if (!Schema::hasColumn('carts', 'skin_code')) {
                $table->string('skin_code')->nullable()->after('product_id')->index();
            }
            
            // Make other columns nullable that are required by CustomCartController
            // Note: MySQL doesn't support making NOT NULL columns nullable in a single ALTER
            // We need to change column definitions
            
            // We'll drop and recreate the table, or modify each column
            // For simplicity, let's check if we can modify individual columns
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            if (Schema::hasColumn('carts', 'skin_code')) {
                $table->dropColumn('skin_code');
            }
        });
    }
};