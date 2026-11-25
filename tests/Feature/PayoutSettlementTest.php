<?php

namespace Tests\Feature;

use App\Services\PayoutSettlement;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PayoutSettlementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_paid_payout_debits_wallet_and_settlement_once(): void
    {
        $ids = $this->people();
        $this->order($ids, '40.00');
        $this->fund($ids['seller']->id, '40.00');
        $balance = DB::table('users')->where('id', $ids['seller']->id)->value('balance');

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('seller_payout_requests')->where('seller_id', $ids['seller']->id)->value('id');

        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.approve', $requestId))->assertRedirect();
        $this->assertSame(0, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$requestId)->count());
        $this->assertSame(0, DB::table('wallet_transactions')->where('source', 'seller_payout:'.$requestId)->count());

        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $requestId))->assertRedirect();
        app(PayoutSettlement::class)->debitPaidPayout('seller_payout', $requestId, $ids['seller']->id, '40.00', $ids['admin']->id);

        $this->assertSame('0.00', number_format((float) DB::table('wallets')->where('user_id', $ids['seller']->id)->value('amount'), 2, '.', ''));
        $this->assertSame(1, DB::table('wallet_transactions')->where('source', 'seller_payout:'.$requestId)->where('type', 'debit')->count());
        $entry = DB::table('settlement_entries')->where('reference', 'seller_payout:'.$requestId)->first();
        $this->assertNotNull($entry);
        $this->assertSame('seller_payout', $entry->kind);
        $this->assertSame('debit', $entry->entry_type);
        $this->assertSame('40.00', number_format((float) $entry->amount, 2, '.', ''));
        $this->assertSame($balance, DB::table('users')->where('id', $ids['seller']->id)->value('balance'));
    }

    public function test_paid_courier_payout_debits_the_courier_wallet(): void
    {
        $ids = $this->people();
        DB::table('business_settings')->updateOrInsert(
            ['type' => 'delivery_boy_commission'],
            ['value' => '15']
        );
        \Illuminate\Support\Facades\Cache::forget('business_settings');
        DB::table('orders')->insert([
            'user_id' => $ids['customer']->id,
            'seller_id' => $ids['seller']->id,
            'assign_delivery_boy' => $ids['courier']->id,
            'code' => 'SETTLE-COURIER-'.uniqid(),
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => 'delivered',
            'grand_total' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->fund($ids['courier']->id, '15.00');
        $this->actingAs($ids['courier'])->post(route('courier.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('courier_payout_requests')->where('delivery_boy_id', $ids['courier']->id)->value('id');
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.approve', $requestId))->assertRedirect();
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.paid', $requestId))->assertRedirect();

        $this->assertSame('0.00', number_format((float) DB::table('wallets')->where('user_id', $ids['courier']->id)->value('amount'), 2, '.', ''));
        $this->assertSame(1, DB::table('wallet_transactions')->where('source', 'courier_payout:'.$requestId)->where('type', 'debit')->count());
        $this->assertSame(1, DB::table('settlement_entries')->where('reference', 'courier_payout:'.$requestId)->where('user_id', $ids['courier']->id)->where('entry_type', 'debit')->count());
    }

    public function test_paid_payout_rejects_an_insufficient_wallet(): void
    {
        $ids = $this->people();
        $this->order($ids, '40.00');
        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('seller_payout_requests')->where('seller_id', $ids['seller']->id)->value('id');
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.approve', $requestId))->assertRedirect();
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $requestId))->assertStatus(409);
        $this->assertSame('approved', DB::table('seller_payout_requests')->where('id', $requestId)->value('status'));
        $this->assertSame(0, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$requestId)->count());
    }

    private function people(): array
    {
        $stamp = now();
        $make = function (string $name, string $type) use ($stamp) {
            $row = [
                'name' => $name,
                'email' => strtolower(str_replace(' ', '_', $name)).'_'.uniqid().'@test.com',
                'user_type' => $type,
                'banned' => 0,
                'email_verified_at' => $stamp,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ];
            if ($type === 'seller') {
                $row['seller_type'] = 'store_partner';
                $row['serial_no'] = random_int(1000, 9999);
            }
            $id = DB::table('users')->insertGetId($row);

            return \App\Models\User::findOrFail($id);
        };

        return [
            'seller' => $make('Settlement Seller', 'seller'),
            'customer' => $make('Settlement Customer', 'customer'),
            'courier' => $make('Settlement Courier', 'delivery_boy'),
            'admin' => $make('Settlement Admin', 'admin'),
        ];
    }

    private function fund(int $userId, string $amount): void
    {
        DB::table('wallets')->insert([
            'user_id' => $userId,
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function order(array $ids, string $profit): void
    {
        $stamp = now();
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $ids['customer']->id,
            'seller_id' => $ids['seller']->id,
            'code' => 'SETTLE-SELLER-'.uniqid(),
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => 'delivered',
            'grand_total' => 10,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'seller_id' => $ids['seller']->id,
            'quantity' => 1,
            'price' => 10,
            'payment_status' => 'unpaid',
            'delivery_status' => 'delivered',
            'seller_profit_amount' => $profit,
            'source_seller_profit_amount' => '0.00',
            'admin_profit_amount' => '0.00',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }
}
