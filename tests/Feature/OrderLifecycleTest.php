<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_paid_confirmed_delivery_credits_once_then_payout_debits_and_refund_approval_does_not_reverse(): void
    {
        $people = $this->people();
        $orderId = $this->order($people, '10.00');
        $seller = $people['seller'];
        $customer = $people['customer'];
        $admin = $people['admin'];
        $balanceBefore = DB::table('users')->where('id', $seller->id)->value('balance');

        $this->actingAs($customer)->post(route('customer.payment.store', $orderId))->assertRedirect();
        $this->assertSame('pending', DB::table('payment_intents')->where('order_id', $orderId)->value('status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $orderId)->count());

        $this->actingAs($customer)->post(route('customer.payment.status', $orderId), ['status' => 'paid'])->assertRedirect();
        $this->assertSame('paid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $orderId)->count());

        $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $orderId,
            'status' => 'confirmed',
        ])->assertOk();
        $this->assertSame('confirmed', DB::table('orders')->where('id', $orderId)->value('delivery_status'));
        $this->assertSame((string) $people['courier']->id, (string) DB::table('orders')->where('id', $orderId)->value('assign_delivery_boy'));

        $this->actingAs($seller)->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $orderId,
            'status' => 'delivered',
        ])->assertOk();
        $this->assertSame('delivered', DB::table('orders')->where('id', $orderId)->value('delivery_status'));
        $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $orderId)->count());
        $this->assertSame('10.00', $this->money(DB::table('wallets')->where('user_id', $seller->id)->value('amount')));

        $this->actingAs($seller)->post(route('seller.payouts.store'))->assertRedirect();
        $payoutId = (int) DB::table('seller_payout_requests')->where('seller_id', $seller->id)->value('id');
        $this->assertSame('pending', DB::table('seller_payout_requests')->where('id', $payoutId)->value('status'));
        $this->assertSame('10.00', $this->money(DB::table('wallets')->where('user_id', $seller->id)->value('amount')));

        $this->actingAs($admin)->post(route('admin.seller_payouts.approve', $payoutId))->assertRedirect();
        $this->assertSame('approved', DB::table('seller_payout_requests')->where('id', $payoutId)->value('status'));
        $this->assertSame(0, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$payoutId)->count());

        $this->actingAs($admin)->post(route('admin.seller_payouts.paid', $payoutId))->assertRedirect();
        $this->assertSame('paid', DB::table('seller_payout_requests')->where('id', $payoutId)->value('status'));
        $this->assertSame('0.00', $this->money(DB::table('wallets')->where('user_id', $seller->id)->value('amount')));
        $this->assertSame('debit', DB::table('settlement_entries')->where('reference', 'seller_payout:'.$payoutId)->value('entry_type'));
        $this->assertSame(1, DB::table('wallet_transactions')->where('order_id', $orderId)->where('type', 'credit')->count());

        $this->actingAs($customer)->post(route('customer.refunds.store', $orderId), [
            'reason' => 'Arrived damaged',
        ])->assertRedirect();
        $refundId = (int) DB::table('customer_refund_requests')->where('order_id', $orderId)->value('id');
        $this->actingAs($admin)->post(route('admin.refund_requests.approve', $refundId))->assertRedirect();

        $this->assertSame('approved', DB::table('customer_refund_requests')->where('id', $refundId)->value('status'));
        $this->assertSame('0.00', $this->money(DB::table('wallets')->where('user_id', $seller->id)->value('amount')));
        $this->assertSame(1, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$payoutId)->count());
        $this->assertSame(1, DB::table('wallet_transactions')->where('order_id', $orderId)->count());
        $this->assertSame($balanceBefore, DB::table('users')->where('id', $seller->id)->value('balance'));
    }

    public function test_confirming_payment_after_delivery_credits_the_seller_once(): void
    {
        $people = $this->people();
        $orderId = $this->order($people, '8.50');

        $this->actingAs($people['customer'])->post(route('customer.payment.store', $orderId))->assertRedirect();
        $this->actingAs($people['seller'])->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $orderId,
            'status' => 'confirmed',
        ])->assertOk();
        $this->actingAs($people['seller'])->post(route('seller.orders.update_delivery_status'), [
            'order_id' => $orderId,
            'status' => 'delivered',
        ])->assertOk();

        $this->assertSame('delivered', DB::table('orders')->where('id', $orderId)->value('delivery_status'));
        $this->assertSame('unpaid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $orderId)->count());

        $this->actingAs($people['customer'])->post(route('customer.payment.status', $orderId), ['status' => 'paid'])->assertRedirect();

        $this->assertSame('paid', DB::table('orders')->where('id', $orderId)->value('payment_status'));
        $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $orderId)->count());
        $this->assertSame('8.50', $this->money(DB::table('wallets')->where('user_id', $people['seller']->id)->value('amount')));

        $this->actingAs($people['customer'])->post(route('customer.payment.status', $orderId), ['status' => 'paid'])
            ->assertSessionHasErrors('payment');
        $this->assertSame(1, DB::table('delivery_earning_operations')->where('order_id', $orderId)->count());
    }

    private function people(): array
    {
        $make = function (string $name, string $type, ?string $sellerType = null): User {
            $id = DB::table('users')->insertGetId([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).uniqid().'@test.com',
                'user_type' => $type,
                'seller_type' => $sellerType,
                'banned' => 0,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return User::findOrFail($id);
        };

        $admin = $make('Lifecycle Admin', 'admin');
        Permission::findOrCreate('review_customer_refunds', 'web');
        $admin->givePermissionTo('review_customer_refunds');

        return [
            'customer' => $make('Lifecycle Customer', 'customer'),
            'seller' => $make('Lifecycle Seller', 'seller', 'store_partner'),
            'courier' => $make('Lifecycle Courier', 'delivery_boy'),
            'admin' => $admin,
        ];
    }

    private function order(array $people, string $profit): int
    {
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $people['customer']->id,
            'seller_id' => $people['seller']->id,
            'assign_delivery_boy' => $people['courier']->id,
            'code' => 'LIFE'.uniqid(),
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => 'pending',
            'grand_total' => $profit,
            'shipping_address' => json_encode(['address' => '14 Mall Road', 'city' => 'Lahore', 'phone' => '03001234567']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'seller_id' => $people['seller']->id,
            'quantity' => 1,
            'price' => $profit,
            'payment_status' => 'unpaid',
            'delivery_status' => 'pending',
            'seller_profit_amount' => $profit,
            'source_seller_profit_amount' => '0.00',
            'admin_profit_amount' => '0.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $orderId;
    }

    private function money($amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
