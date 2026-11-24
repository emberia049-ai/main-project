<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

\Illuminate\Foundation\AliasLoader::getInstance(
    \Illuminate\Support\Facades\Facade::defaultAliases()->all()
)->register();

class CourierOperationsTest extends TestCase
{
    private ?int $createdAddonId = null;
    private ?int $previousAddonActivated = null;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('database/migrations/2026_11_24_150000_add_courier_assignment_storage.php'))->up();
        (require base_path('database/migrations/2026_11_24_150100_create_courier_cod_collections.php'))->up();
        $this->activateDeliveryBoyAddon();
    }

    protected function tearDown(): void
    {
        if ($this->createdAddonId) {
            DB::table('addons')->where('id', $this->createdAddonId)->delete();
        } elseif ($this->previousAddonActivated !== null) {
            DB::table('addons')->where('unique_identifier', 'delivery_boy')->update(['activated' => $this->previousAddonActivated]);
        }
        Cache::forget('addons');
        parent::tearDown();
    }

    public function test_admin_assignment_persists_and_replacement_creates_no_earning(): void
    {
        $ids = $this->seedOrder('pending', 'unpaid');
        try {
            $admin = User::findOrFail($ids['admin']);
            $this->actingAs($admin)->post(route('orders.delivery-boy-assign'), [
                'order_id' => $ids['order'],
                'delivery_boy' => $ids['courier'],
            ])->assertOk();

            $order = DB::table('orders')->where('id', $ids['order'])->first();
            $this->assertSame($ids['courier'], (int) $order->assign_delivery_boy);
            $this->assertNotNull($order->delivery_history_date);

            $this->actingAs($admin)->post(route('orders.delivery-boy-assign'), [
                'order_id' => $ids['order'],
                'delivery_boy' => $ids['otherCourier'],
            ])->assertOk();

            $this->assertSame($ids['otherCourier'], (int) DB::table('orders')->where('id', $ids['order'])->value('assign_delivery_boy'));
            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_other_courier_cannot_open_order_or_cancel_request(): void
    {
        $ids = $this->seedOrder('pending', 'unpaid');
        try {
            DB::table('orders')->where('id', $ids['order'])->update(['assign_delivery_boy' => $ids['courier']]);
            $other = User::findOrFail($ids['otherCourier']);

            $this->actingAs($other)->get(route('delivery-boy.order-detail', $ids['order']))->assertForbidden();
            $this->actingAs($other)->get(route('cancel-request', $ids['order']))->assertForbidden();
            $this->assertSame('pending', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_courier_cannot_mark_order_paid(): void
    {
        $ids = $this->seedOrder('on_the_way', 'unpaid');
        try {
            DB::table('orders')->where('id', $ids['order'])->update(['assign_delivery_boy' => $ids['courier']]);
            $courier = User::findOrFail($ids['courier']);

            $this->assertFalse(Route::has('delivery-boy.orders.update_payment_status'));
            $this->actingAs($courier)->post(route('seller.orders.update_payment_status'), [
                'order_id' => $ids['order'],
                'status' => 'paid',
            ])->assertNotFound();
            $this->actingAs($courier)->post(route('delivery-boy.orders.update_delivery_status'), [
                'order_id' => $ids['order'],
                'status' => 'paid',
            ])->assertStatus(422);

            $this->assertSame('unpaid', DB::table('orders')->where('id', $ids['order'])->value('payment_status'));
            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_unpaid_cod_delivery_records_one_collection_without_payment_or_earning(): void
    {
        $ids = $this->seedOrder('on_the_way', 'unpaid');
        try {
            DB::table('orders')->where('id', $ids['order'])->update([
                'assign_delivery_boy' => $ids['courier'],
                'payment_type' => 'cash_on_delivery',
            ]);
            $before = DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count();
            $courier = User::findOrFail($ids['courier']);
            $deliver = fn () => $this->actingAs($courier)->post(route('delivery-boy.orders.update_delivery_status'), [
                'order_id' => $ids['order'],
                'status' => 'delivered',
            ]);

            $deliver()->assertOk();
            $deliver()->assertOk();

            $this->assertSame(1, DB::table('courier_cod_collections')->where('order_id', $ids['order'])->count());
            $this->assertSame('cod:'.$ids['order'].':'.$ids['courier'], DB::table('courier_cod_collections')->where('order_id', $ids['order'])->value('reference'));
            $this->assertSame('unpaid', DB::table('orders')->where('id', $ids['order'])->value('payment_status'));
            $this->assertSame($before, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
            $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    private function activateDeliveryBoyAddon(): void
    {
        if (!Schema::hasTable('addons')) {
            return;
        }
        $existing = DB::table('addons')->where('unique_identifier', 'delivery_boy')->first();
        if ($existing) {
            $this->previousAddonActivated = (int) $existing->activated;
            DB::table('addons')->where('id', $existing->id)->update(['activated' => 1]);
        } else {
            $columns = array_flip(Schema::getColumnListing('addons'));
            $row = array_intersect_key([
                'name' => 'Delivery Boy',
                'unique_identifier' => 'delivery_boy',
                'activated' => 1,
                'version' => '1.0',
                'created_at' => now(),
                'updated_at' => now(),
            ], $columns);
            $this->createdAddonId = DB::table('addons')->insertGetId($row);
        }
        Cache::forget('addons');
    }

    private function seedOrder(string $deliveryStatus, string $paymentStatus): array
    {
        $stamp = now();
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Courier Seller',
            'email' => 'courier_seller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $customerId = DB::table('users')->insertGetId([
            'name' => 'Courier Customer',
            'email' => 'courier_customer_' . uniqid() . '@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Courier Admin',
            'email' => 'courier_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $courierId = DB::table('users')->insertGetId([
            'name' => 'Assigned Courier',
            'email' => 'courier_assigned_' . uniqid() . '@test.com',
            'user_type' => 'delivery_boy',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $otherId = DB::table('users')->insertGetId([
            'name' => 'Other Courier',
            'email' => 'courier_other_' . uniqid() . '@test.com',
            'user_type' => 'delivery_boy',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $customerId,
            'seller_id' => $sellerId,
            'code' => 'COD' . uniqid(),
            'payment_status' => $paymentStatus,
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => $deliveryStatus,
            'grand_total' => 10,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'seller_id' => $sellerId,
            'quantity' => 1,
            'price' => 10,
            'payment_status' => $paymentStatus,
            'delivery_status' => $deliveryStatus,
            'seller_profit_amount' => '10.00',
            'source_seller_profit_amount' => '0.00',
            'admin_profit_amount' => '0.00',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return [
            'seller' => $sellerId,
            'customer' => $customerId,
            'admin' => $adminId,
            'courier' => $courierId,
            'otherCourier' => $otherId,
            'order' => $orderId,
        ];
    }

    private function cleanup(array $ids): void
    {
        if (!empty($ids['order'])) {
            if (Schema::hasTable('courier_cod_collections')) {
                DB::table('courier_cod_collections')->where('order_id', $ids['order'])->delete();
            }
            if (Schema::hasTable('delivery_histories')) {
                DB::table('delivery_histories')->where('order_id', $ids['order'])->delete();
            }
            DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->delete();
            DB::table('wallet_transactions')->where('order_id', $ids['order'])->delete();
            DB::table('order_details')->where('order_id', $ids['order'])->delete();
            DB::table('orders')->where('id', $ids['order'])->delete();
        }
        $users = array_filter([
            $ids['seller'] ?? null,
            $ids['customer'] ?? null,
            $ids['admin'] ?? null,
            $ids['courier'] ?? null,
            $ids['otherCourier'] ?? null,
        ]);
        if ($users) {
            DB::table('wallets')->whereIn('user_id', $users)->delete();
            DB::table('notifications')->whereIn('notifiable_id', $users)->delete();
            DB::table('users')->whereIn('id', $users)->delete();
        }
    }
}
