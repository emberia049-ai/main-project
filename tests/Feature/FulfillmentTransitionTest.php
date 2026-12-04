<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FulfillmentTransitionTest extends TestCase
{
    public function test_seller_pending_to_confirmed_writes_order_and_detail(): void
    {
        $ids = $this->seedOrder('pending', 'unpaid');
        try {
            $response = $this->actingAs(User::findOrFail($ids['seller']))
                ->post(route('seller.orders.update_delivery_status'), [
                    'order_id' => $ids['order'],
                    'status' => 'confirmed',
                ]);

            $response->assertOk();
            $this->assertSame('confirmed', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
            $this->assertSame('confirmed', DB::table('order_details')->where('id', $ids['detail'])->value('delivery_status'));
            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_seller_pending_to_delivered_is_rejected(): void
    {
        $ids = $this->seedOrder('pending', 'paid');
        try {
            $response = $this->actingAs(User::findOrFail($ids['seller']))
                ->post(route('seller.orders.update_delivery_status'), [
                    'order_id' => $ids['order'],
                    'status' => 'delivered',
                ]);

            $response->assertStatus(422);
            $this->assertSame('pending', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_seller_delivered_paid_order_creates_earning_once(): void
    {
        $ids = $this->seedOrder('on_the_way', 'paid');
        try {
            $seller = User::findOrFail($ids['seller']);
            $first = $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
                'order_id' => $ids['order'],
                'status' => 'delivered',
            ]);
            $second = $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
                'order_id' => $ids['order'],
                'status' => 'delivered',
            ]);

            $first->assertOk();
            $second->assertOk();
            $this->assertSame('delivered', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
            $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
            $this->assertSame(1, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_admin_delivered_creates_earning_once(): void
    {
        $ids = $this->seedOrder('on_the_way', 'paid');
        try {
            $admin = User::findOrFail($ids['admin']);
            $first = $this->actingAs($admin)->post(route('orders.update_delivery_status'), [
                'order_id' => $ids['order'],
                'status' => 'delivered',
            ]);
            $second = $this->actingAs($admin)->post(route('orders.update_delivery_status'), [
                'order_id' => $ids['order'],
                'status' => 'delivered',
            ]);

            $first->assertOk();
            $second->assertOk();
            $this->assertSame('delivered', DB::table('orders')->where('id', $ids['order'])->value('delivery_status'));
            $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
            $this->assertSame(1, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    private function seedOrder(string $deliveryStatus, string $paymentStatus): array
    {
        $stamp = now();
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Fulfillment Seller',
            'email' => 'fulfill_seller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $shopId = DB::table('shops')->insertGetId([
            'user_id' => $sellerId,
            'name' => 'Fulfillment Shop ' . uniqid(),
            'commission_percentage' => 0,
            'commission_type' => 'percentage',
        ]);
        $customerId = DB::table('users')->insertGetId([
            'name' => 'Fulfillment Customer',
            'email' => 'fulfill_customer_' . uniqid() . '@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Fulfillment Admin',
            'email' => 'fulfill_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        // The admin delivery-status route requires the Spatie permission.
        $admin = User::findOrFail($adminId);
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'update_order_delivery_status', 'guard_name' => 'web']);
        $admin->assignRole($role);
        if (!$role->hasPermissionTo('update_order_delivery_status')) {
            $role->givePermissionTo('update_order_delivery_status');
        }
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $customerId,
            'seller_id' => $sellerId,
            'code' => 'FUL' . uniqid(),
            'payment_status' => $paymentStatus,
            'delivery_status' => $deliveryStatus,
            'grand_total' => 10,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $detailId = DB::table('order_details')->insertGetId([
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
            'shop' => $shopId,
            'customer' => $customerId,
            'admin' => $adminId,
            'order' => $orderId,
            'detail' => $detailId,
        ];
    }

    private function cleanup(array $ids): void
    {
        $users = array_filter([
            $ids['seller'] ?? null,
            $ids['customer'] ?? null,
            $ids['courier'] ?? null,
            $ids['otherCourier'] ?? null,
            $ids['admin'] ?? null,
        ]);
        if (!empty($ids['order'])) {
            if (Schema::hasTable('delivery_histories')) {
                DB::table('delivery_histories')->where('order_id', $ids['order'])->delete();
            }
            DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->delete();
            DB::table('wallet_transactions')->where('order_id', $ids['order'])->delete();
            DB::table('order_details')->where('order_id', $ids['order'])->delete();
            DB::table('orders')->where('id', $ids['order'])->delete();
        }
        if ($users) {
            DB::table('model_has_roles')->whereIn('model_id', $users)->delete();
            DB::table('model_has_permissions')->whereIn('model_id', $users)->delete();
            DB::table('wallets')->whereIn('user_id', $users)->delete();
            DB::table('notifications')->whereIn('notifiable_id', $users)->delete();
            DB::table('shops')->whereIn('user_id', $users)->delete();
            DB::table('users')->whereIn('id', $users)->delete();
        }
    }
}
