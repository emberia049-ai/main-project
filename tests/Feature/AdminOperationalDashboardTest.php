<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AdminOperationalDashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_open_the_operational_dashboard(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        Permission::findOrCreate('view_seller_kyc', 'web');
        Permission::findOrCreate('view_customer_refunds', 'web');
        $admin->givePermissionTo('view_seller_kyc');
        $admin->givePermissionTo('view_customer_refunds');

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Operational dashboard', false)
            ->assertSee('Seller approvals', false)
            ->assertSee('Seller KYC', false)
            ->assertSee('Product moderation', false)
            ->assertSee('Commission settings', false)
            ->assertSee('Order fulfillment', false)
            ->assertSee('Seller payouts', false)
            ->assertSee('Courier payouts', false)
            ->assertSee('Customer refunds', false)
            ->assertSee('COD remittances', false)
            ->assertSee('adminNav', false);
    }

    public function test_dashboard_counts_payout_refund_and_cod_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $seller = $this->user('Payout Seller', 'seller');

        if (\Illuminate\Support\Facades\Schema::hasTable('seller_payout_requests')) {
            DB::table('seller_payout_requests')->insert([
                'seller_id' => $seller->id,
                'amount' => 50,
                'status' => 'pending',
                'history' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $lines = app(\App\Services\AdminOperationalReport::class)->lines();
        $this->assertArrayHasKey('payouts', $lines);
        $this->assertArrayHasKey('refunds', $lines);
        $this->assertArrayHasKey('cod', $lines);
        $this->assertStringStartsWith('Open seller payout requests ', $lines['payouts'][0]);
        $this->assertStringStartsWith('Pending refund requests ', $lines['refunds'][0]);
        $this->assertStringStartsWith('Open COD collections ', $lines['cod'][0]);

        $html = $this->actingAs($admin)->get(route('admin.operations.dashboard'))->assertOk()->getContent();
        $this->assertTrue(
            str_contains($html, 'Admin/Operations/Dashboard') || str_contains($html, 'Admin\/Operations\/Dashboard')
        );
        $this->assertStringContainsString('Open seller payout requests', $html);
        $this->assertStringContainsString('Pending refund requests', $html);
        $this->assertStringContainsString('Open COD collections', $html);
        $this->assertStringContainsString('seller-payouts', $html);
        $this->assertStringContainsString('refund-requests', $html);
    }

    public function test_dashboard_counts_seller_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $before = [
            'total' => DB::table('users')->where('user_type', 'seller')->count(),
            'active' => $this->activeSellers(),
            'pending' => $this->pendingShops(),
            'suspended' => DB::table('users')->where('user_type', 'seller')->where('banned', 1)->count(),
        ];
        $this->seller('REPORT-ACTIVE', 1, 0, null);
        $this->seller('REPORT-PENDING', 0, 0, null);
        $this->seller('REPORT-SUSPENDED', 0, 1, null);

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Total sellers '.($before['total'] + 3), false)
            ->assertSee('Active sellers '.($before['active'] + 1), false)
            ->assertSee('Pending sellers '.($before['pending'] + 1), false)
            ->assertSee('Suspended sellers '.($before['suspended'] + 1), false);
    }

    public function test_dashboard_counts_product_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $seller = $this->seller('REPORT-PRODUCTS', 1, 0, null);
        $before = [
            'total' => DB::table('products')->count(),
            'approved' => DB::table('products')->where('approved', 1)->count(),
            'published' => DB::table('products')->where('published', 1)->count(),
            'pending' => $this->pendingProducts(),
            'imported' => DB::table('product_seller_map')->where('imported', 1)->count(),
        ];
        $this->product($seller, 'REPORT-APPROVED', 1, 1, null);
        $this->product($seller, 'REPORT-PENDING', 0, 0, null);
        $product = $this->product($seller, 'REPORT-IMPORTED', 1, 0, null);
        DB::table('product_seller_map')->insert([
            'product_id' => $product,
            'seller_id' => $seller,
            'source_seller_id' => $seller,
            'original_skin' => 'REPORTSKU',
            'imported' => 1,
            'is_live' => 1,
            'lineage_depth' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Total products '.($before['total'] + 3), false)
            ->assertSee('Approved products '.($before['approved'] + 2), false)
            ->assertSee('Published products '.($before['published'] + 1), false)
            ->assertSee('Pending products '.($before['pending'] + 1), false)
            ->assertSee('Imported listings '.($before['imported'] + 1), false);
    }

    public function test_dashboard_counts_order_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $before = [];
        foreach (['pending', 'confirmed', 'on_the_way', 'delivered', 'cancelled'] as $status) {
            $before[$status] = DB::table('orders')->where('delivery_status', $status)->count();
        }
        $total = DB::table('orders')->count();
        foreach (array_keys($before) as $status) {
            $this->order('REPORT-'.$status, $status, null);
        }

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Total orders '.($total + 5), false)
            ->assertSee('Pending orders '.($before['pending'] + 1), false)
            ->assertSee('Confirmed orders '.($before['confirmed'] + 1), false)
            ->assertSee('On the way orders '.($before['on_the_way'] + 1), false)
            ->assertSee('Delivered orders '.($before['delivered'] + 1), false)
            ->assertSee('Cancelled orders '.($before['cancelled'] + 1), false);
    }

    public function test_dashboard_counts_payment_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $before = [
            'total' => DB::table('payment_intents')->count(),
            'pending' => DB::table('payment_intents')->where('status', 'pending')->count(),
            'paid' => DB::table('payment_intents')->where('status', 'paid')->count(),
            'failed' => DB::table('payment_intents')->where('status', 'failed')->count(),
            'cancelled' => DB::table('payment_intents')->where('status', 'cancelled')->count(),
        ];
        foreach (['pending', 'paid', 'failed', 'cancelled'] as $status) {
            $order = $this->order('REPORT-PAY-'.$status, 'pending', null);
            DB::table('payment_intents')->insert([
                'order_id' => $order,
                'user_id' => $admin->id,
                'method' => 'manual',
                'status' => $status,
                'amount' => 10,
                'history' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Total payment intents '.($before['total'] + 4), false)
            ->assertSee('Pending payment intents '.($before['pending'] + 1), false)
            ->assertSee('Paid payment intents '.($before['paid'] + 1), false)
            ->assertSee('Failed payment intents '.($before['failed'] + 1), false)
            ->assertSee('Cancelled payment intents '.($before['cancelled'] + 1), false);
    }

    public function test_dashboard_counts_moderation_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $seller = $this->seller('REPORT-MOD', 0, 0, 'Incomplete papers');
        $before = [
            'pending' => $this->pendingProducts(),
            'approved' => DB::table('products')->where('approved', 1)->count(),
            'rejected' => DB::table('products')->where('approved', 0)->whereNotNull('catalog_rejection_reason')->where('catalog_rejection_reason', '!=', '')->count(),
            'pendingSellers' => $this->pendingShops(),
            'approvedSellers' => DB::table('shops')->where('verification_status', 1)->count(),
            'suspended' => DB::table('users')->where('user_type', 'seller')->where('banned', 1)->count(),
        ];
        $this->product($seller, 'REPORT-MOD-PENDING', 0, 0, null);
        $this->product($seller, 'REPORT-MOD-APPROVED', 1, 0, null);
        $this->product($seller, 'REPORT-MOD-REJECTED', 0, 0, 'Not allowed');
        $this->seller('REPORT-MOD-OK', 1, 0, null);
        $this->seller('REPORT-MOD-BAN', 0, 1, null);

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Pending moderation products '.($before['pending'] + 1), false)
            ->assertSee('Approved moderation products '.($before['approved'] + 1), false)
            ->assertSee('Rejected moderation products '.($before['rejected'] + 1), false)
            ->assertSee('Pending moderation sellers '.$before['pendingSellers'], false)
            ->assertSee('Approved moderation sellers '.($before['approvedSellers'] + 1), false)
            ->assertSee('Suspended moderation sellers '.($before['suspended'] + 1), false);
    }

    public function test_dashboard_counts_commission_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        DB::table('business_settings')->updateOrInsert(['type' => 'seller_commission_type'], ['value' => 'product_based']);
        DB::table('business_settings')->updateOrInsert(['type' => 'vendor_commission_activation'], ['value' => '0']);
        Cache::forget('business_settings');
        $seller = $this->seller('REPORT-COMM', 1, 0, null);
        DB::table('shops')->where('user_id', $seller)->update(['commission_percentage' => 8]);
        $categories = DB::table('categories')->where('commision_rate', '>', 0)->orWhere('seller_commission_rate', '>', 0)->count();
        $sellers = DB::table('shops')->where('commission_percentage', '>', 0)->count();
        $products = DB::table('products')->where('admin_commission_rate', '>', 0)->count();
        DB::table('categories')->insert([
            'name' => 'Report Category',
            'slug' => 'report-category-'.uniqid(),
            'parent_id' => 0,
            'level' => 0,
            'commision_rate' => 5,
            'commission_rate_type' => 'percentage',
            'seller_commission_rate' => 0,
            'seller_commission_rate_type' => 'percentage',
            'digital' => 0,
        ]);
        $this->product($seller, 'REPORT-COMM-PRODUCT', 1, 0, null, '12.5');

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Active commission mode Product-Wise', false)
            ->assertSee('Configured categories '.($categories + 1), false)
            ->assertSee('Configured sellers '.$sellers, false)
            ->assertSee('Product-wise commission products '.($products + 1), false);
    }

    public function test_dashboard_counts_fulfillment_metrics(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $courier = $this->user('Report Courier', 'delivery_boy');
        $assigned = DB::table('orders')->whereNotNull('assign_delivery_boy')->where('assign_delivery_boy', '!=', 0)->count();
        $open = DB::table('orders')->where(function ($query) {
            $query->whereNull('assign_delivery_boy')->orWhere('assign_delivery_boy', 0);
        })->count();
        $delivered = DB::table('orders')->where('delivery_status', 'delivered')->count();
        $pending = DB::table('orders')->where('delivery_status', 'pending')->count();
        $this->order('REPORT-ASSIGNED', 'confirmed', $courier->id);
        $this->order('REPORT-OPEN', 'pending', null);
        $this->order('REPORT-DONE', 'delivered', $courier->id);

        $this->actingAs($admin)->get(route('admin.operations.dashboard'))
            ->assertOk()
            ->assertSee('Courier assigned orders '.($assigned + 2), false)
            ->assertSee('Unassigned courier orders '.($open + 1), false)
            ->assertSee('Delivered fulfillment orders '.($delivered + 1), false)
            ->assertSee('Pending fulfillment orders '.($pending + 1), false);
    }

    public function test_dashboard_filters_and_search_results(): void
    {
        $admin = $this->user('Report Admin', 'admin');
        $seller = $this->seller('REPORT-FIND-SHOP', 0, 0, null);
        $this->product($seller, 'REPORT-FIND-PRODUCT', 0, 0, null);
        $this->order('REPORT-FIND-ORDER', 'confirmed', null);

        $this->actingAs($admin)->get(route('admin.operations.dashboard', [
            'section' => 'sellers',
            'q' => 'REPORT-FIND-SHOP',
            'status' => 'pending',
        ]))->assertOk()->assertSee('Report seller REPORT-FIND-SHOP pending', false);

        $this->actingAs($admin)->get(route('admin.operations.dashboard', [
            'section' => 'products',
            'q' => 'REPORT-FIND-PRODUCT',
        ]))->assertOk()->assertSee('Report product REPORT-FIND-PRODUCT pending', false);

        $this->actingAs($admin)->get(route('admin.operations.dashboard', [
            'section' => 'orders',
            'q' => 'REPORT-FIND-ORDER',
            'status' => 'confirmed',
        ]))->assertOk()->assertSee('Report order REPORT-FIND-ORDER confirmed', false);

        $this->actingAs($admin)->get(route('admin.operations.dashboard', [
            'section' => 'sellers',
            'q' => 'REPORT-NOT-THERE',
        ]))->assertOk()->assertSee('No matching records.', false);

        $this->actingAs($admin)->from(route('admin.operations.dashboard'))
            ->get(route('admin.operations.dashboard', ['section' => 'unknown']))
            ->assertRedirect(route('admin.operations.dashboard'))
            ->assertSessionHasErrors('section');
    }

    public function test_non_admin_users_cannot_open_the_dashboard(): void
    {
        foreach (['customer', 'seller', 'delivery_boy'] as $type) {
            $this->actingAs($this->user('Report '.$type, $type))
                ->get(route('admin.operations.dashboard'))
                ->assertNotFound();
        }
    }

    private function activeSellers(): int
    {
        return DB::table('users')->join('shops', 'shops.user_id', '=', 'users.id')
            ->where('users.user_type', 'seller')->where('users.banned', 0)->where('shops.verification_status', 1)
            ->distinct()->count('users.id');
    }

    private function pendingShops(): int
    {
        return DB::table('shops')->join('users', 'users.id', '=', 'shops.user_id')
            ->where('users.user_type', 'seller')->where('users.banned', 0)->where('shops.verification_status', 0)
            ->where(function ($query) {
                $query->whereNull('shops.profile_rejection_reason')->orWhere('shops.profile_rejection_reason', '');
            })->count();
    }

    private function pendingProducts(): int
    {
        return DB::table('products')->where('approved', 0)
            ->where(function ($query) {
                $query->whereNull('catalog_rejection_reason')->orWhere('catalog_rejection_reason', '');
            })->count();
    }

    private function seller(string $name, int $verified, int $banned, ?string $reason): int
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => strtolower($name).uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => $banned,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('shops')->insert([
            'user_id' => $id,
            'name' => $name,
            'verification_status' => $verified,
            'profile_rejection_reason' => $reason,
            'commission_percentage' => 0,
            'commission_type' => 'percentage',
        ]);

        return $id;
    }

    private function product(int $sellerId, string $name, int $approved, int $published, ?string $reason, ?string $rate = null): int
    {
        return DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => strtolower($name).'-'.uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => 100,
            'approved' => $approved,
            'published' => $published,
            'auction_product' => 0,
            'digital' => 0,
            'catalog_rejection_reason' => $reason,
            'admin_commission_rate' => $rate,
        ]);
    }

    private function order(string $code, string $delivery, ?int $courier): int
    {
        $customer = $this->user($code.' Customer', 'customer');

        return DB::table('orders')->insertGetId([
            'user_id' => $customer->id,
            'seller_id' => $customer->id,
            'assign_delivery_boy' => $courier,
            'code' => $code,
            'payment_status' => 'unpaid',
            'delivery_status' => $delivery,
            'grand_total' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function user(string $name, string $type): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).uniqid().'@test.com',
            'user_type' => $type,
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }
}
