<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCommissionInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_commission_settings_use_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('business_settings.vendor_commission'))
            ->assertOk()
            ->assertSee('Admin\/Commission\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Commission settings', false)
            ->assertSee('Category\/Seller Additive', false)
            ->assertSee('minimumWithdraw', false);
    }

    private function admin(): User
    {
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Commission Layout Admin',
            'email' => 'commission_layout_'.uniqid().'@bighouz.test',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = User::findOrFail($adminId);
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        return $admin;
    }
}