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
        if (Schema::hasTable('shops') && !Schema::hasColumn('shops', 'commission_type')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->string('commission_type', 20)->default('percentage')->nullable()->after('commission_percentage');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('shops') && Schema::hasColumn('shops', 'commission_type')) {
            Schema::table('shops', function (Blueprint $table) {
                $table->dropColumn('commission_type');
            });
        }
    }
};
