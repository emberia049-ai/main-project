<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminCourierPayoutsInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_courier_payouts_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.courier_payouts.index'))
            ->assertOk()
            ->assertSee('Admin\/CourierPayouts\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Courier payout requests', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'courier-payout-layout-admin@bighouz.test']);
        $admin->name = 'Courier Payout Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}