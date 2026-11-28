<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_dashboard_uses_dedicated_inertia_layout(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin\/Dashboard\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Admin navigation', false)
            ->assertSee('Command', false)
            ->assertSee('Operational dashboard', false);
    }

    public function test_operational_dashboard_uses_dedicated_inertia_layout(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Admin\/Operations\/Dashboard', false)
            ->assertSee('adminNav', false)
            ->assertSee('Seller payouts', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'layout-admin@bighouz.test']);
        $admin->name = 'Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}