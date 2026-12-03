<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class SellerKycPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')
            || !\Illuminate\Support\Facades\Schema::hasColumn('permissions', 'section')) {
            if ($this->command) {
                $this->command->warn('Skipped seller KYC permission seeding: the application permissions table with section support is missing.');
            }
            return;
        }

        foreach (['view_seller_kyc', 'review_seller_kyc'] as $name) {
            \Illuminate\Support\Facades\DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['section' => 'seller', 'updated_at' => now()]
            );
        }

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
