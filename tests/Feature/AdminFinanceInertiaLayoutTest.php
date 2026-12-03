<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminFinanceInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cod_remittances_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.cod_remittances.index'))
            ->assertOk()
            ->assertSee('Admin\/CodRemittances\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('COD remittances', false);
    }

    public function test_refund_requests_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.refund_requests.index'))
            ->assertOk()
            ->assertSee('Admin\/RefundRequests\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Refund requests', false);
    }

    public function test_deposit_requests_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.deposit_requests'))
            ->assertOk()
            ->assertSee('Admin\/Deposits\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Wallet deposit requests', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'finance-layout-admin@bighouz.test']);
        $admin->name = 'Finance Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();
        Permission::findOrCreate('view_customer_refunds', 'web');
        $admin->givePermissionTo('view_customer_refunds');

        return $admin;
    }
}
