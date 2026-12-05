<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        foreach (['seller_payout_requests', 'courier_payout_requests', 'settlement_entries'] as $table) {
            if (Schema::hasTable($table)) {
                DB::statement('ALTER TABLE `'.$table.'` ENGINE=InnoDB');
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        foreach (['seller_payout_requests', 'courier_payout_requests', 'settlement_entries'] as $table) {
            if (Schema::hasTable($table)) {
                DB::statement('ALTER TABLE `'.$table.'` ENGINE=MyISAM');
            }
        }
    }
};
