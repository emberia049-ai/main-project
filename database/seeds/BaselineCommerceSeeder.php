<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently ensures the minimum canonical commerce baseline that routed tests and
 * the app's `get_setting()` helpers depend on. Insert-if-missing only: it never
 * overwrites an existing row, so it is safe to run against any environment.
 *
 * Run before the routed feature suite, or after a test may have removed a global
 * setting or baseline currency:
 *   DB_DATABASE=bighouz_test php artisan db:seed --class=BaselineCommerceSeeder --force
 */
class BaselineCommerceSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('currencies') || !Schema::hasTable('business_settings')) {
            return;
        }

        $now = now();
        $currencies = [
            ['id' => 1, 'name' => 'U.S. Dollar', 'symbol' => '$', 'exchange_rate' => 1.0, 'status' => 1, 'code' => 'USD'],
            ['id' => 9, 'name' => 'Euro', 'symbol' => '€', 'exchange_rate' => 0.85, 'status' => 1, 'code' => 'EUR'],
            ['id' => 29, 'name' => 'Pakistani Rupee', 'symbol' => 'Rs', 'exchange_rate' => 279.0, 'status' => 1, 'code' => 'PKR'],
        ];
        foreach ($currencies as $currency) {
            if (!DB::table('currencies')->where('id', $currency['id'])->exists()) {
                DB::table('currencies')->insert($currency + ['created_at' => $now, 'updated_at' => $now]);
            }
        }

        $settings = [
            'system_default_currency' => '29',
            'home_default_currency' => '29',
            'currency_format' => '29',
            'vendor_system_activation' => '1',
        ];
        foreach ($settings as $type => $value) {
            if (!DB::table('business_settings')->where('type', $type)->exists()) {
                DB::table('business_settings')->insert([
                    'type' => $type, 'value' => $value, 'lang' => null, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }
}
