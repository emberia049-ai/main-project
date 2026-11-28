<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCodRemittanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('database/migrations/2026_11_24_150100_create_courier_cod_collections.php'))->up();
        (require base_path('database/migrations/2026_11_24_160000_create_courier_cod_remittances.php'))->up();
    }

    public function test_admin_sees_filtered_remittance_list_and_json_api(): void
    {
        $ids = $this->seedRemittance();
        try {
            $this->actingAs(User::findOrFail($ids['admin']))->get(route('admin.cod_remittances.index'))
                ->assertOk()
                ->assertSee('COD remittances', false)
                ->assertSee('remit:'.$ids['collection'], false)
                ->assertSee('courier COD Courier', false)
                ->assertSee('ORD-LIST', false);

            $this->actingAs(User::findOrFail($ids['admin']))->get(route('admin.cod_remittances.index', ['q' => 'ORD-LIST']))
                ->assertOk()
                ->assertSee('remit:'.$ids['collection'])
                ->assertDontSee('remit:'.$ids['otherCollection']);

            $this->actingAs(User::findOrFail($ids['seller']))->get(route('admin.cod_remittances.index'))->assertNotFound();

            $this->actingAs(User::findOrFail($ids['admin']))->getJson(route('admin.cod_remittances.list', ['q' => 'COD Courier']))
                ->assertOk()
                ->assertJsonPath('filters.q', 'COD Courier')
                ->assertJsonPath('data.0.reference', 'remit:'.$ids['collection']);
        } finally {
            $this->cleanup($ids);
        }
    }

    private function seedRemittance(): array
    {
        $stamp = now();
        $admin = DB::table('users')->insertGetId([
            'name' => 'Remit Admin',
            'email' => 'remit_admin_'.uniqid().'@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $courier = DB::table('users')->insertGetId([
            'name' => 'COD Courier',
            'email' => 'cod_courier_'.uniqid().'@test.com',
            'user_type' => 'delivery_boy',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $seller = DB::table('users')->insertGetId([
            'name' => 'Remit Seller',
            'email' => 'remit_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $order = DB::table('orders')->insertGetId([
            'user_id' => $seller,
            'seller_id' => $seller,
            'code' => 'ORD-LIST',
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => 'delivered',
            'grand_total' => 25,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $otherOrder = DB::table('orders')->insertGetId([
            'user_id' => $seller,
            'seller_id' => $seller,
            'code' => 'ORD-OTHER',
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => 'delivered',
            'grand_total' => 12,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $collection = DB::table('courier_cod_collections')->insertGetId([
            'order_id' => $order,
            'delivery_boy_id' => $courier,
            'amount' => 25,
            'reference' => 'cod:'.$order.':'.$courier,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $otherCollection = DB::table('courier_cod_collections')->insertGetId([
            'order_id' => $otherOrder,
            'delivery_boy_id' => $courier,
            'amount' => 12,
            'reference' => 'cod:'.$otherOrder.':'.$courier,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        DB::table('courier_cod_remittances')->insert([
            'collection_id' => $collection,
            'admin_user_id' => $admin,
            'amount' => 25,
            'reference' => 'remit:'.$collection,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return compact('admin', 'courier', 'seller', 'order', 'otherOrder', 'collection', 'otherCollection');
    }

    private function cleanup(array $ids): void
    {
        DB::table('courier_cod_remittances')->whereIn('collection_id', [$ids['collection'], $ids['otherCollection']])->delete();
        DB::table('courier_cod_collections')->whereIn('id', [$ids['collection'], $ids['otherCollection']])->delete();
        DB::table('orders')->whereIn('id', [$ids['order'], $ids['otherOrder']])->delete();
        DB::table('users')->whereIn('id', [$ids['admin'], $ids['courier'], $ids['seller']])->delete();
    }
}