<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CustomerRefundWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private ?int $currencyId = null;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('database/migrations/2026_11_24_220000_create_customer_refund_requests.php'))->up();
        $this->currencyId = DB::table('currencies')->insertGetId([
            'name' => 'Test currency', 'symbol' => 'Rs', 'exchange_rate' => 1, 'status' => 1, 'code' => 'TST',
        ]);
        DB::table('business_settings')->updateOrInsert(['type' => 'system_default_currency'], ['value' => (string) $this->currencyId]);
        Cache::forget('business_settings');
        Cache::forget('system_default_currency');
    }

    public function test_customer_can_request_a_refund_for_a_delivered_order_and_see_history(): void
    {
        $people = $this->people();
        $order = $this->order($people, 'delivered', 'REFUND-OWN');
        $pending = $this->order($people, 'pending', 'REFUND-PENDING');

        $this->actingAs($people['customer'])->get(route('customerorders.index'))
            ->assertOk()
            ->assertSee('Refund requests', false);
        $this->actingAs($people['customer'])->get(route('purchase_history.details', encrypt($order)))
            ->assertOk()
            ->assertSee('Request a refund', false)
            ->assertSee('Refund requests', false);
        $this->actingAs($people['customer'])->get(route('purchase_history.details', encrypt($pending)))
            ->assertOk()
            ->assertDontSee('Request a refund', false);

        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $order), [
            'reason' => 'Damaged on arrival',
            'note' => 'Box was crushed',
        ])->assertRedirect(route('customer.refunds.index'));

        $this->actingAs($people['customer'])->get(route('customer.refunds.index'))
            ->assertOk()
            ->assertSee('Refund request created.', false)
            ->assertSee('REFUND-OWN', false)
            ->assertSee('Refund status pending', false)
            ->assertSee('Refund reason Damaged on arrival', false)
            ->assertSee('Refund note Box was crushed', false);

        $id = DB::table('customer_refund_requests')->where('order_id', $order)->value('id');
        $this->actingAs($people['customer'])->get(route('customer.refunds.show', $id))
            ->assertOk()
            ->assertSee('Refund history pending', false);

        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $pending), [
            'reason' => 'Too early',
        ])->assertSessionHasErrors('refund');
    }

    public function test_duplicate_refund_requests_are_rejected(): void
    {
        $people = $this->people();
        $order = $this->order($people, 'delivered', 'REFUND-DUP');
        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $order), [
            'reason' => 'Wrong item',
        ])->assertRedirect();

        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $order), [
            'reason' => 'Wrong item again',
        ])->assertSessionHasErrors('refund');
        $this->assertSame(1, DB::table('customer_refund_requests')->where('order_id', $order)->count());
    }

    public function test_admin_lists_filters_and_reviews_refund_requests(): void
    {
        $people = $this->people();
        $order = $this->order($people, 'delivered', 'REFUND-ADMIN');
        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $order), [
            'reason' => 'Missing parts',
        ])->assertRedirect();
        $id = DB::table('customer_refund_requests')->where('order_id', $order)->value('id');

        $this->actingAs($people['admin'])->get(route('admin.refund_requests.index', ['q' => 'Refund Customer', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Refund request '.$id.' Refund Customer REFUND-ADMIN pending', false);
        $this->actingAs($people['admin'])->get(route('admin.refund_requests.index', ['status' => 'processed']))
            ->assertOk()
            ->assertSee('No refund requests.', false);
        $this->actingAs($people['admin'])->get(route('admin.refund_requests.index', ['status' => 'banana']))
            ->assertSessionHasErrors('status');

        $this->actingAs($people['admin'])->get(route('admin.refund_requests.show', $id))
            ->assertOk()
            ->assertSee('Customer Refund Customer', false)
            ->assertSee('Order REFUND-ADMIN', false)
            ->assertSee('Refund reason Missing parts', false)
            ->assertSee('Refund status pending', false)
            ->assertSee('Refund history pending', false);

        $this->actingAs($people['staff'])->getJson(route('admin.refund_requests.index'))->assertForbidden();
        $this->actingAs($people['customer'])->getJson(route('admin.refund_requests.show', $id))->assertNotFound();
        $this->actingAs($people['seller'])->get(route('customer.refunds.index'))->assertRedirect(route('user.login'));
        $this->actingAs($people['courier'])->getJson(route('admin.refund_requests.index'))->assertNotFound();
    }

    public function test_admin_transitions_reject_invalid_changes_and_create_no_settlement(): void
    {
        $people = $this->people();
        $order = $this->order($people, 'delivered', 'REFUND-FLOW');
        $otherOrder = $this->order($people, 'delivered', 'REFUND-OTHER', $people['other']->id);
        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $order), [
            'reason' => 'Not as described',
        ])->assertRedirect();
        $this->actingAs($people['other'])->post(route('customer.refunds.store', $otherOrder), [
            'reason' => 'Other claim',
        ])->assertRedirect();
        $id = DB::table('customer_refund_requests')->where('order_id', $order)->value('id');
        $otherId = DB::table('customer_refund_requests')->where('order_id', $otherOrder)->value('id');

        $this->actingAs($people['customer'])->getJson(route('customer.refunds.show', $otherId))->assertNotFound();

        $earnings = DB::table('delivery_earning_operations')->count();
        $wallets = DB::table('wallet_transactions')->count();
        $histories = DB::table('commission_histories')->count();
        $collections = Schema::hasTable('courier_cod_collections') ? DB::table('courier_cod_collections')->count() : null;
        $remittances = Schema::hasTable('courier_cod_remittances') ? DB::table('courier_cod_remittances')->count() : null;
        $legacy = Schema::hasTable('refund_requests') ? DB::table('refund_requests')->count() : 0;

        $this->actingAs($people['admin'])->post(route('admin.refund_requests.processed', $id))
            ->assertSessionHasErrors('refund');
        $this->assertSame('pending', DB::table('customer_refund_requests')->where('id', $id)->value('status'));

        $this->actingAs($people['admin'])->post(route('admin.refund_requests.approve', $id))
            ->assertRedirect()
            ->assertSessionHas('success', 'Refund request approved.');
        $this->actingAs($people['admin'])->post(route('admin.refund_requests.reject', $id))
            ->assertSessionHasErrors('refund');
        $this->actingAs($people['admin'])->post(route('admin.refund_requests.processed', $id))
            ->assertSessionHas('success', 'Refund request processed.');
        $this->actingAs($people['admin'])->post(route('admin.refund_requests.processed', $id))
            ->assertSessionHasErrors('refund');
        $this->actingAs($people['admin'])->get(route('admin.refund_requests.show', $id))
            ->assertSee('Refund status processed', false)
            ->assertSee('Refund history processed', false);

        $this->actingAs($people['admin'])->post(route('admin.refund_requests.reject', $otherId))
            ->assertSessionHas('success', 'Refund request rejected.');

        $this->assertSame($earnings, DB::table('delivery_earning_operations')->count());
        $this->assertSame($wallets, DB::table('wallet_transactions')->count());
        $this->assertSame($histories, DB::table('commission_histories')->count());
        if ($collections !== null) {
            $this->assertSame($collections, DB::table('courier_cod_collections')->count());
        }
        if ($remittances !== null) {
            $this->assertSame($remittances, DB::table('courier_cod_remittances')->count());
        }
        if (Schema::hasTable('refund_requests')) {
            $this->assertSame($legacy, DB::table('refund_requests')->count());
        }
        if (Schema::hasTable('payments')) {
            $this->assertSame(0, DB::table('payments')->where('created_at', '>=', now()->subMinute())->count());
        }
    }

    public function test_refund_view_and_review_permissions_do_not_grant_processing(): void
    {
        $people = $this->people();
        $order = $this->order($people, 'delivered', 'REFUND-PERM');
        $this->actingAs($people['customer'])->post(route('customer.refunds.store', $order), ['reason' => 'Damaged'])
            ->assertRedirect();
        $id = (int) DB::table('customer_refund_requests')->where('order_id', $order)->value('id');
        $people['admin']->revokePermissionTo('process_customer_refunds');

        $this->actingAs($people['admin'])->get(route('admin.refund_requests.index'))->assertOk();
        $this->actingAs($people['admin'])->post(route('admin.refund_requests.approve', $id))->assertRedirect();
        $this->actingAs($people['admin'])->postJson(route('admin.refund_requests.processed', $id))->assertForbidden();
        $this->assertSame('approved', DB::table('customer_refund_requests')->where('id', $id)->value('status'));
    }

    private function people(): array
    {
        $stamp = now();
        $make = function (string $name, string $type) use ($stamp) {
            $id = DB::table('users')->insertGetId([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '_', $name)).'_'.uniqid().'@test.com',
                'user_type' => $type,
                'banned' => 0,
                'email_verified_at' => $stamp,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);

            return User::findOrFail($id);
        };

        $admin = $make('Refund Admin', 'admin');
        foreach (['view_customer_refunds', 'review_customer_refunds', 'process_customer_refunds'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        $admin->givePermissionTo(['view_customer_refunds', 'review_customer_refunds', 'process_customer_refunds']);

        return [
            'customer' => $make('Refund Customer', 'customer'),
            'other' => $make('Refund Other', 'customer'),
            'seller' => $make('Refund Seller', 'seller'),
            'courier' => $make('Refund Courier', 'delivery_boy'),
            'admin' => $admin,
            'staff' => $make('Refund Staff', 'staff'),
        ];
    }

    private function order(array $people, string $status, string $code, ?int $userId = null): int
    {
        $stamp = now();

        return DB::table('orders')->insertGetId([
            'user_id' => $userId ?: $people['customer']->id,
            'code' => $code,
            'payment_status' => 'paid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => $status,
            'grand_total' => 25,
            'date' => $stamp->timestamp,
            'shipping_address' => json_encode(['name' => 'Refund Buyer', 'address' => '1 Test Road']),
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }
}
