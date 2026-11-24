<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CourierCashReconciliationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('database/migrations/2026_11_24_150000_add_courier_assignment_storage.php'))->up();
        (require base_path('database/migrations/2026_11_24_150100_create_courier_cod_collections.php'))->up();
        (require base_path('database/migrations/2026_11_24_160000_create_courier_cod_remittances.php'))->up();
    }

    public function test_admin_remits_one_open_collection_once_without_payment_or_earning(): void
    {
        $ids = $this->seedCash();
        try {
            $admin = User::findOrFail($ids['admin']);
            $post = fn () => $this->actingAs($admin)->post(route('collection-from-delivery-boy'), [
                'collection_id' => $ids['collection'],
            ]);

            $first = $post();
            $second = $post();

            $first->assertOk();
            $second->assertOk();
            $this->assertSame($first->json('id'), $second->json('id'));
            $this->assertSame('remit:'.$ids['collection'], $first->json('reference'));
            $this->assertSame(1, DB::table('courier_cod_remittances')->where('collection_id', $ids['collection'])->count());
            $this->assertSame('unpaid', DB::table('orders')->where('id', $ids['order'])->value('payment_status'));
            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
            $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_courier_sees_only_own_collections_and_remitted_state(): void
    {
        $ids = $this->seedCash();
        try {
            $otherCollection = DB::table('courier_cod_collections')->insertGetId([
                'order_id' => $ids['otherOrder'],
                'delivery_boy_id' => $ids['otherCourier'],
                'amount' => 40,
                'reference' => 'cod:'.$ids['otherOrder'].':'.$ids['otherCourier'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $openCollection = DB::table('courier_cod_collections')->insertGetId([
                'order_id' => $ids['openOrder'],
                'delivery_boy_id' => $ids['courier'],
                'amount' => 15,
                'reference' => 'cod:'.$ids['openOrder'].':'.$ids['courier'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('courier_cod_remittances')->insert([
                'collection_id' => $ids['collection'],
                'admin_user_id' => $ids['admin'],
                'amount' => 10,
                'reference' => 'remit:'.$ids['collection'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $courier = User::findOrFail($ids['courier']);
            $this->actingAs($courier)->get(route('total-collection'))->assertOk();
            $page = app(\App\Http\Controllers\DeliveryBoyController::class)->total_collection(request());
            $props = (function () {
                return $this->props;
            })->call($page);

            $rows = collect($props['collectionsHistory']);
            $this->assertCount(2, $rows);
            $this->assertSame([$openCollection, $ids['collection']], $rows->pluck('id')->all());
            $this->assertSame(['open', 'remitted'], $rows->pluck('state')->all());
            $this->assertSame([false, true], $rows->pluck('remitted')->all());
            $this->assertFalse($rows->contains(fn ($row) => $row['order_code'] === 'ORD-'.$ids['otherOrder']));
        } finally {
            $this->cleanup($ids);
        }
    }

    private function seedCash(): array
    {
        $stamp = now();
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Remit Seller',
            'email' => 'remit_seller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Remit Admin',
            'email' => 'remit_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $courierId = DB::table('users')->insertGetId([
            'name' => 'Remit Courier',
            'email' => 'remit_courier_' . uniqid() . '@test.com',
            'user_type' => 'delivery_boy',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $otherId = DB::table('users')->insertGetId([
            'name' => 'Remit Other',
            'email' => 'remit_other_' . uniqid() . '@test.com',
            'user_type' => 'delivery_boy',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $orderId = $this->order($sellerId, $courierId, 'unpaid');
        $openOrder = $this->order($sellerId, $courierId, 'unpaid');
        $otherOrder = $this->order($sellerId, $otherId, 'unpaid');
        $collectionId = DB::table('courier_cod_collections')->insertGetId([
            'order_id' => $orderId,
            'delivery_boy_id' => $courierId,
            'amount' => 10,
            'reference' => 'cod:'.$orderId.':'.$courierId,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return [
            'seller' => $sellerId,
            'admin' => $adminId,
            'courier' => $courierId,
            'otherCourier' => $otherId,
            'order' => $orderId,
            'openOrder' => $openOrder,
            'otherOrder' => $otherOrder,
            'collection' => $collectionId,
        ];
    }

    private function order(int $sellerId, int $courierId, string $paymentStatus): int
    {
        $stamp = now();

        return DB::table('orders')->insertGetId([
            'user_id' => $sellerId,
            'seller_id' => $sellerId,
            'assign_delivery_boy' => $courierId,
            'code' => 'RMT' . uniqid(),
            'payment_status' => $paymentStatus,
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => 'delivered',
            'grand_total' => 10,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }

    private function cleanup(array $ids): void
    {
        $orders = array_filter([$ids['order'] ?? null, $ids['openOrder'] ?? null, $ids['otherOrder'] ?? null]);
        if ($orders && Schema::hasTable('courier_cod_collections')) {
            $collectionIds = DB::table('courier_cod_collections')->whereIn('order_id', $orders)->pluck('id');
            if ($collectionIds->isNotEmpty() && Schema::hasTable('courier_cod_remittances')) {
                DB::table('courier_cod_remittances')->whereIn('collection_id', $collectionIds)->delete();
            }
            DB::table('courier_cod_collections')->whereIn('order_id', $orders)->delete();
            DB::table('orders')->whereIn('id', $orders)->delete();
        }
        DB::table('users')->whereIn('id', array_filter([
            $ids['seller'] ?? null,
            $ids['admin'] ?? null,
            $ids['courier'] ?? null,
            $ids['otherCourier'] ?? null,
        ]))->delete();
    }
}
