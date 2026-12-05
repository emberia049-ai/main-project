<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql' || !Schema::hasTable('customer_wallet_deposit_requests')) {
            return;
        }

        $engine = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'customer_wallet_deposit_requests')
            ->value('ENGINE');

        if (strcasecmp((string) $engine, 'InnoDB') !== 0) {
            DB::statement('ALTER TABLE customer_wallet_deposit_requests ENGINE=InnoDB');
        }
    }

    public function down(): void
    {
        // Keep wallet deposit review transactional during application rollback.
    }
};
