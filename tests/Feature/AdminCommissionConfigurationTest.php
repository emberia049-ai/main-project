<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\CommissionResolverService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCommissionConfigurationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_switch_between_product_wise_and_category_seller_mode(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('business_settings.vendor_commission'))
            ->assertOk()
            ->assertSee('Admin\/Commission\/Index', false)
            ->assertSee('category_based', false);

        $this->actingAs($admin)->post(route('business_settings.update'), [
            'types' => ['seller_commission_type'],
            'seller_commission_type' => 'category_based',
        ])->assertRedirect();

        $this->assertSame('category_based', $this->setting('seller_commission_type'));
        $this->assertSame('1', (string) $this->setting('vendor_commission_activation'));
        Cache::forget('business_settings');
        $product = new Product();
        $product->admin_commission_rate = null;
        $this->assertFalse(app(CommissionResolverService::class)->isProductWiseMode());
        $this->assertTrue(app(CommissionResolverService::class)->hasValidCommissionForApproval($product));

        $this->actingAs($admin)->post(route('business_settings.update'), [
            'types' => ['seller_commission_type'],
            'seller_commission_type' => 'product_based',
        ])->assertRedirect();

        $this->assertSame('product_based', $this->setting('seller_commission_type'));
        $this->assertSame('0', (string) $this->setting('vendor_commission_activation'));
        Cache::forget('business_settings');
        $this->assertTrue(app(CommissionResolverService::class)->isProductWiseMode());
        $this->assertFalse(app(CommissionResolverService::class)->hasValidCommissionForApproval($product));
        $product->admin_commission_rate = '12.5';
        $this->assertTrue(app(CommissionResolverService::class)->hasValidCommissionForApproval($product));
    }

    public function test_admin_can_save_minimum_seller_withdraw_threshold(): void
    {
        $admin = $this->admin();
        $previous = $this->setting('minimum_seller_amount_withdraw');

        $this->actingAs($admin)->post(route('business_settings.update'), [
            'types' => ['minimum_seller_amount_withdraw'],
            'minimum_seller_amount_withdraw' => '125.50',
        ])->assertRedirect();

        $this->assertSame('125.50', (string) $this->setting('minimum_seller_amount_withdraw'));
        Cache::forget('business_settings');

        if ($previous !== null) {
            $this->setSetting('minimum_seller_amount_withdraw', $previous);
        } else {
            DB::table('business_settings')->where('type', 'minimum_seller_amount_withdraw')->delete();
        }
        Cache::forget('business_settings');
    }

    public function test_admin_can_save_percentage_and_flat_category_commission_and_seller_share(): void
    {
        $admin = $this->admin();
        $main = $this->category(0, 0);
        $sub = $this->category($main, 1);
        $leaf = $this->category($sub, 2);

        $this->actingAs($admin)->put(route('categories.update', $main), $this->categoryPayload($main, '0', '12.5', 'percentage', '4', 'percentage'))
            ->assertRedirect();
        $this->assertCommission($main, 12.5, 'percentage', 4, 'percentage');

        $this->actingAs($admin)->put(route('categories.update', $sub), $this->categoryPayload($sub, (string) $main, '250', 'flat', '40', 'flat'))
            ->assertRedirect();
        $this->assertCommission($sub, 250, 'flat', 40, 'flat');

        $this->actingAs($admin)->put(route('categories.update', $leaf), $this->categoryPayload($leaf, (string) $sub, '8', 'percentage', '15', 'flat'))
            ->assertRedirect();
        $this->assertCommission($leaf, 8, 'percentage', 15, 'flat');

        $this->actingAs($admin)->get(route('categories.edit', $main))->assertOk()
            ->assertSee('commission_rate_type', false)
            ->assertSee('seller_commission_rate_type', false);
    }

    public function test_negative_and_invalid_commission_values_are_rejected(): void
    {
        $admin = $this->admin();
        $categoryId = $this->category(0, 0);
        $shopId = $this->shop();

        $this->actingAs($admin)->from(route('categories.edit', $categoryId))->put(route('categories.update', $categoryId), $this->categoryPayload($categoryId, '0', '-5', 'percentage', '0', 'percentage'))
            ->assertRedirect(route('categories.edit', $categoryId));
        $this->assertSame(0.0, (float) DB::table('categories')->where('id', $categoryId)->value('commision_rate'));
        $this->assertStringContainsString('cannot be negative', $this->flashText());

        $this->actingAs($admin)->from(route('sellers.index'))->post(route('set_seller_based_commission'), [
            'seller_ids' => (string) $shopId,
            'commission_type' => 'percentage',
            'commission_percentage' => '-2',
        ])->assertRedirect(route('sellers.index'));
        $this->assertSame(0.0, (float) DB::table('shops')->where('id', $shopId)->value('commission_percentage'));
        $this->assertStringContainsString('cannot be negative', $this->flashText());

        $this->actingAs($admin)->post(route('set_seller_based_commission'), [
            'seller_ids' => (string) $shopId,
            'commission_type' => 'flat',
            'commission_percentage' => 'abc',
        ])->assertRedirect();
        $this->assertStringContainsString('number', strtolower($this->flashText()));
    }

    public function test_admin_can_save_seller_profile_commission_as_percentage_or_flat(): void
    {
        $admin = $this->admin();
        $shopId = $this->shop();

        $this->actingAs($admin)->post(route('set_seller_based_commission'), [
            'seller_ids' => (string) $shopId,
            'commission_type' => 'percentage',
            'commission_percentage' => '7.5',
        ])->assertRedirect();
        $shop = DB::table('shops')->where('id', $shopId)->first();
        $this->assertSame('percentage', $shop->commission_type);
        $this->assertEquals(7.5, (float) $shop->commission_percentage);

        $this->actingAs($admin)->post(route('set_seller_based_commission'), [
            'seller_ids' => (string) $shopId,
            'commission_type' => 'flat',
            'commission_percentage' => '150',
        ])->assertRedirect();
        $shop = DB::table('shops')->where('id', $shopId)->first();
        $this->assertSame('flat', $shop->commission_type);
        $this->assertEquals(150.0, (float) $shop->commission_percentage);
    }

    public function test_non_admin_cannot_view_or_update_commission_configuration(): void
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Commission Outsider',
            'email' => 'commission_outsider_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'banned' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $seller = User::find($sellerId);
        $categoryId = $this->category(0, 0);
        $shopId = $this->shop();

        $this->actingAs($seller)->get(route('business_settings.vendor_commission'))->assertNotFound();
        $this->actingAs($seller)->post(route('business_settings.update'), [
            'types' => ['seller_commission_type'],
            'seller_commission_type' => 'product_based',
        ])->assertNotFound();
        $this->actingAs($seller)->put(route('categories.update', $categoryId), $this->categoryPayload($categoryId, '0', '10', 'percentage', '1', 'percentage'))
            ->assertNotFound();
        $this->actingAs($seller)->post(route('set_seller_based_commission'), [
            'seller_ids' => (string) $shopId,
            'commission_type' => 'percentage',
            'commission_percentage' => '5',
        ])->assertNotFound();
    }

    private function admin(): User
    {
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Commission Admin',
            'email' => 'commission_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = User::find($adminId);
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        return $admin;
    }

    private function category(int $parentId, int $level): int
    {
        return DB::table('categories')->insertGetId([
            'name' => 'Commission Category ' . uniqid(),
            'slug' => 'commission-category-' . uniqid(),
            'parent_id' => $parentId,
            'level' => $level,
            'commision_rate' => 0,
            'commission_rate_type' => 'percentage',
            'seller_commission_rate' => 0,
            'seller_commission_rate_type' => 'percentage',
            'digital' => 0,
        ]);
    }

    private function categoryPayload(int $id, string $parentId, string $rate, string $type, string $sellerRate, string $sellerType): array
    {
        return [
            'name' => 'Commission Category ' . $id,
            'parent_id' => $parentId,
            'digital' => 0,
            'commision_rate' => $rate,
            'commission_rate_type' => $type,
            'seller_commission_rate' => $sellerRate,
            'seller_commission_rate_type' => $sellerType,
            'lang' => 'en',
        ];
    }

    private function assertCommission(int $id, float $rate, string $type, float $sellerRate, string $sellerType): void
    {
        $row = DB::table('categories')->where('id', $id)->first();
        $this->assertEquals($rate, (float) $row->commision_rate);
        $this->assertSame($type, $row->commission_rate_type);
        $this->assertEquals($sellerRate, (float) $row->seller_commission_rate);
        $this->assertSame($sellerType, $row->seller_commission_rate_type);
    }

    private function shop(): int
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Commission Seller',
            'email' => 'commission_seller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'banned' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('shops')->insertGetId([
            'user_id' => $sellerId,
            'name' => 'Commission Shop ' . uniqid(),
            'commission_percentage' => 0,
            'commission_type' => 'percentage',
        ]);
    }

    private function setting(string $type): ?string
    {
        return DB::table('business_settings')->where('type', $type)->value('value');
    }

    private function flashText(): string
    {
        return collect(session('flash_notification'))->pluck('message')->implode(' ');
    }
}
