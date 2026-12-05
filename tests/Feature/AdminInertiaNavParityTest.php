<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminInertiaNav;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminInertiaNavParityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_inertia_nav_covers_mvp_commerce_ops_links(): void
    {
        $nav = app(AdminInertiaNav::class);
        $hrefs = $nav->hrefs();

        $this->assertGreaterThanOrEqual(14, count($hrefs));
        $this->assertContains(route('admin.deposit_requests'), $hrefs);
        $this->assertContains(route('admin.brand_partners.index'), $hrefs);
        $this->assertContains(route('admin.brand_inquiries.index'), $hrefs);
        $this->assertNotContains(route('admin.seller_kyc.index'), $hrefs);
        $this->assertNotContains(route('admin.refund_requests.index'), $hrefs);
    }

    public function test_inertia_nav_hrefs_load_for_admin_without_server_error(): void
    {
        $admin = $this->admin();
        $hrefs = app(AdminInertiaNav::class)->hrefs();

        foreach ($hrefs as $href) {
            $response = $this->actingAs($admin)->get($href);
            $this->assertLessThan(
                500,
                $response->getStatusCode(),
                "GET {$href} returned {$response->getStatusCode()}"
            );
        }
    }

    public function test_admin_and_staff_menu_matches_catalog_orders_and_pos_access(): void
    {
        config(['cache.default' => 'array']);
        Cache::put('addons', collect([(object) ['unique_identifier' => 'pos_system', 'activated' => 1]]));

        $catalogAndOrders = ['products.all', 'categories.index', 'all_orders.index', 'admin.fulfillment.orders'];
        foreach (['admin', 'staff'] as $type) {
            $user = new User;
            $user->name = "Nav {$type}";
            $user->email = "nav-role-{$type}@bighouz.test";
            $user->user_type = $type;
            $user->save();
            $this->actingAs($user);

            foreach ($catalogAndOrders as $name) {
                $this->assertNotContains(route($name), app(AdminInertiaNav::class)->hrefs());
                $this->get(route($name))->assertForbidden();
            }

            foreach (['show_all_products', 'view_product_categories', 'view_all_orders', 'pos_manager'] as $permission) {
                $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }

            $hrefs = app(AdminInertiaNav::class)->hrefs();
            foreach ($catalogAndOrders as $name) {
                $this->assertContains(route($name), $hrefs);
                $this->get(route($name))->assertOk();
            }

            if ($type === 'admin') {
                $this->assertContains(route('poin-of-sales.index'), $hrefs);
                $this->get(route('poin-of-sales.index'))->assertOk();
                $this->assertContains(route('admin.legacy.hub'), $hrefs);
            } else {
                $this->assertNotContains(route('poin-of-sales.index'), $hrefs);
                $this->get(route('poin-of-sales.index'))->assertForbidden();
                $this->assertNotContains(route('admin.legacy.hub'), $hrefs);
                $this->get(route('admin.legacy.hub'))->assertNotFound();
            }
        }
    }

    private function admin(): User
    {
        $admin = User::firstOrNew(['email' => 'nav-parity-admin@bighouz.test']);
        $admin->name = 'Nav Parity Admin';
        $admin->user_type = 'admin';
        $admin->save();

        return $admin;
    }
}
