<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class OfflinePaymentApprovalPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')
            || !\Illuminate\Support\Facades\Schema::hasColumn('permissions', 'section')) {
            if ($this->command) {
                $this->command->warn('Skipped offline approval permission seeding: the application permissions table with section support is missing.');
            }
            return;
        }

        foreach ([
            'view_all_offline_wallet_recharges',
            'approve_offline_wallet_recharges',
            'approve_offline_customer_package_payments',
        ] as $name) {
            \Illuminate\Support\Facades\DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['section' => 'wallet', 'updated_at' => now()]
            );
        }

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
