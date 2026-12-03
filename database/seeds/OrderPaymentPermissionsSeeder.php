<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class OrderPaymentPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('permissions')
            || !\Illuminate\Support\Facades\Schema::hasColumn('permissions', 'section')) {
            if ($this->command) {
                $this->command->warn('Skipped order payment permission seeding: the application permissions table with section support is missing.');
            }
            return;
        }

        foreach (['assign_delivery_boy_for_orders', 'update_order_delivery_status', 'update_order_payment_status'] as $name) {
            \Illuminate\Support\Facades\DB::table('permissions')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['section' => 'orders', 'updated_at' => now()]
            );
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('roles')
            && \Illuminate\Support\Facades\Schema::hasTable('role_has_permissions')) {
            $permission = Permission::findByName('update_order_payment_status', 'web');
            $financeManager = Role::firstOrCreate(['name' => 'finance_manager', 'guard_name' => 'web']);
            if (!$financeManager->hasPermissionTo($permission)) {
                $financeManager->givePermissionTo($permission);
            }
            $operationsManager = Role::firstOrCreate(['name' => 'order_operations_manager', 'guard_name' => 'web']);
            foreach (['assign_delivery_boy_for_orders', 'update_order_delivery_status'] as $name) {
                $permission = Permission::findByName($name, 'web');
                if (!$operationsManager->hasPermissionTo($permission)) {
                    $operationsManager->givePermissionTo($permission);
                }
            }
        } elseif ($this->command) {
            $this->command->warn('Created order payment permission but could not attach it to finance_manager because the role tables are missing.');
        }

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
