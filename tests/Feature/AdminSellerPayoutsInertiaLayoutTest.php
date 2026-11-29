<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminSellerPayoutsInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_payouts_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.seller_payouts.index'))
            ->assertOk()
            ->assertSee('Admin\/SellerPayouts\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Seller payout requests', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'payout-layout-admin@bighouz.test']);
        $admin->name = 'Payout Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}