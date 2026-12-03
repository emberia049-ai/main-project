<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminSellerKycInertiaLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_kyc_index_uses_admin_layout_chrome(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.seller_kyc.index'))
            ->assertOk()
            ->assertSee('Admin\/SellerKyc\/Index', false)
            ->assertSee('adminNav', false)
            ->assertSee('adminContext', false)
            ->assertSee('Seller KYC documents', false);
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'kyc-layout-admin@bighouz.test']);
        $admin->name = 'KYC Layout Admin';
        $admin->user_type = 'admin';
        $admin->save();
        Permission::findOrCreate('view_seller_kyc', 'web');
        $admin->givePermissionTo('view_seller_kyc');

        return $admin;
    }
}
