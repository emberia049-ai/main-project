<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class CustomerRefundPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')
            || !\Illuminate\Support\Facades\Schema::hasColumn('permissions', 'section')) {
            if ($this->command) {
                $this->command->warn('Skipped customer refund permission seeding: the application permissions table with section support is missing.');
            }
            return;
        }

        foreach (['view_customer_refunds', 'review_customer_refunds', 'process_customer_refunds'] as $name) {
            \Illuminate\Support\Facades\DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['section' => 'refunds', 'updated_at' => now()]
            );
        }

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
