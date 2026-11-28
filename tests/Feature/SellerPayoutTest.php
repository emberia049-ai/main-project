<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SellerPayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_sees_only_their_own_earnings_ledger(): void
    {
        $ids = $this->people();
        $own = $this->order($ids, $ids['seller']->id, 'delivered', 'LEDGER-OWN-'.uniqid(), '25.00');
        $otherCode = 'LEDGER-OTHER-'.uniqid();
        $other = $this->order($ids, $ids['other']->id, 'delivered', $otherCode, '25.00');
        $openCode = 'LEDGER-OPEN-'.uniqid();
        $this->order($ids, $ids['seller']->id, 'pending', $openCode, '25.00');

        $ownCode = DB::table('orders')->where('id', $own)->value('code');
        $this->actingAs($ids['seller'])->get(route('seller.payouts.ledger'))
            ->assertOk()
            ->assertSee('Earning order '.$ownCode.' 25.00')
            ->assertSee('Eligible payout 25.00')
            ->assertDontSee('Earning order '.$otherCode)
            ->assertDontSee('Earning order '.$openCode);

        $this->actingAs($ids['other'])->get(route('seller.payouts.ledger'))
            ->assertOk()
            ->assertSee('Earning order '.$otherCode.' 25.00')
            ->assertDontSee('Earning order '.$ownCode);

        $this->actingAs($ids['customer'])->get(route('seller.payouts.ledger'))->assertNotFound();
        $this->actingAs($ids['courier'])->get(route('seller.payouts.ledger'))->assertNotFound();
        $this->actingAs($ids['admin'])->get(route('seller.payouts.ledger'))->assertNotFound();
        $this->assertSame(0, DB::table('delivery_earning_operations')->whereIn('order_id', [$own, $other])->count());
    }

    public function test_pending_payouts_and_request_are_limited_to_the_seller(): void
    {
        $ids = $this->people();
        $this->order($ids, $ids['seller']->id, 'delivered', 'PAYOUT-OWN-'.uniqid(), '10.00');

        $this->actingAs($ids['seller'])->get(route('seller.payouts.pending'))
            ->assertOk()
            ->assertSee('Eligible payout 10.00')
            ->assertSee('No pending payouts.');

        $this->actingAs($ids['other'])->post(route('seller.payouts.store'))
            ->assertSessionHasErrors('payout');
        $this->assertSame(0, DB::table('seller_payout_requests')->where('seller_id', $ids['other']->id)->count());

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))
            ->assertRedirect(route('seller.payouts.pending'));
        $this->actingAs($ids['seller'])->get(route('seller.payouts.pending'))
            ->assertOk()
            ->assertSee('Pending payout 10.00 pending')
            ->assertSee('Eligible payout 0.00')
            ->assertSee('Payout history pending')
            ->assertSee('Payout request created.');

        $this->actingAs($ids['customer'])->post(route('seller.payouts.store'))->assertNotFound();
        $this->actingAs($ids['courier'])->post(route('seller.payouts.store'))->assertNotFound();
        $this->actingAs($ids['staff'])->post(route('seller.payouts.store'))->assertNotFound();
    }

    public function test_seller_can_request_partial_payout_amount_and_pay_it(): void
    {
        $ids = $this->people();
        $this->order($ids, $ids['seller']->id, 'delivered', 'PARTIAL-ORDER-'.uniqid(), '40.00');

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'), [
            'amount' => '100.00',
        ])->assertSessionHasErrors('amount');

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'), [
            'amount' => '15.50',
        ])->assertRedirect(route('seller.payouts.pending'));

        $requestId = (int) DB::table('seller_payout_requests')->where('seller_id', $ids['seller']->id)->value('id');
        $this->assertSame('15.50', number_format((float) DB::table('seller_payout_requests')->where('id', $requestId)->value('amount'), 2, '.', ''));

        $this->actingAs($ids['seller'])->get(route('seller.payouts.pending'))
            ->assertOk()
            ->assertSee('Pending payout 15.50 pending')
            ->assertSee('Eligible payout 24.50');

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'), [
            'amount' => '30.00',
        ])->assertSessionHasErrors('payout');

        DB::table('wallets')->insert([
            'user_id' => $ids['seller']->id,
            'amount' => '15.50',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.approve', $requestId))->assertRedirect();
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $requestId))->assertRedirect();
        $this->assertSame(1, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$requestId)->count());
        $this->assertSame('0.00', number_format((float) DB::table('wallets')->where('user_id', $ids['seller']->id)->value('amount'), 2, '.', ''));
    }

    public function test_duplicate_and_ineligible_payout_requests_are_rejected(): void
    {
        $ids = $this->people();
        $order = $this->order($ids, $ids['seller']->id, 'delivered', 'DUP-ORDER-'.uniqid(), '15.00');

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))->assertRedirect();
        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))
            ->assertSessionHasErrors(['payout' => 'A payout request is already open.']);
        $this->assertSame(1, DB::table('seller_payout_requests')->where('seller_id', $ids['seller']->id)->count());

        $idle = $this->people();
        $this->actingAs($idle['seller'])->post(route('seller.payouts.store'))
            ->assertSessionHasErrors(['payout' => 'There is no eligible payout amount.']);
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $order)->count());
        $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $order)->count());
        $this->assertSame(0, DB::table('commission_histories')->where('order_id', $order)->count());
    }

    public function test_admin_lists_filters_and_opens_only_authorized_detail(): void
    {
        $ids = $this->people();
        $this->order($ids, $ids['seller']->id, 'delivered', 'ADMIN-LIST-'.uniqid(), '20.00');
        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('seller_payout_requests')->where('seller_id', $ids['seller']->id)->value('id');

        $this->actingAs($ids['admin'])->get(route('admin.seller_payouts.index', ['q' => 'Payout Seller', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Payout request '.$requestId)
            ->assertSee('Payout Seller')
            ->assertSee('20.00')
            ->assertSee('pending');

        $this->actingAs($ids['admin'])->get(route('admin.seller_payouts.index', ['status' => 'paid']))
            ->assertOk()
            ->assertDontSee('Payout request '.$requestId);

        $this->actingAs($ids['admin'])->get(route('admin.seller_payouts.index', ['status' => 'banana']))
            ->assertSessionHasErrors('status');

        $this->actingAs($ids['admin'])->get(route('admin.seller_payouts.show', $requestId))
            ->assertOk()
            ->assertSee('Seller Payout Seller')
            ->assertSee('Payout amount 20.00')
            ->assertSee('Payout status pending')
            ->assertSee('Payout history pending');

        $this->actingAs($ids['seller'])->get(route('admin.seller_payouts.show', $requestId))->assertNotFound();
        $this->actingAs($ids['customer'])->get(route('admin.seller_payouts.index'))->assertNotFound();
        $this->actingAs($ids['courier'])->get(route('admin.seller_payouts.show', $requestId))->assertNotFound();
        $this->actingAs($ids['staff'])->get(route('admin.seller_payouts.show', $requestId))->assertNotFound();
    }

    public function test_admin_transitions_reject_invalid_changes_and_debit_only_paid_payouts(): void
    {
        $ids = $this->people();
        $order = $this->order($ids, $ids['seller']->id, 'delivered', 'FLOW-ORDER-'.uniqid(), '30.00');
        $collections = DB::table('courier_cod_collections')->count();
        $remittances = DB::table('courier_cod_remittances')->count();
        $earnings = DB::table('delivery_earning_operations')->count();
        $wallets = DB::table('wallet_transactions')->count();

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('seller_payout_requests')->where('seller_id', $ids['seller']->id)->value('id');

        $this->actingAs($ids['courier'])->post(route('admin.seller_payouts.approve', $requestId))->assertNotFound();
        $this->actingAs($ids['staff'])->post(route('admin.seller_payouts.approve', $requestId))->assertNotFound();
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $requestId))
            ->assertSessionHasErrors(['payout' => 'That payout status change is not allowed.']);

        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.approve', $requestId))->assertRedirect();
        $this->assertSame('approved', DB::table('seller_payout_requests')->where('id', $requestId)->value('status'));
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.reject', $requestId))
            ->assertSessionHasErrors(['payout' => 'That payout status change is not allowed.']);

        DB::table('wallets')->insert([
            'user_id' => $ids['seller']->id,
            'amount' => '30.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $requestId))->assertRedirect();
        $this->actingAs($ids['admin'])->get(route('admin.seller_payouts.show', $requestId))
            ->assertOk()
            ->assertSee('Payout status paid')
            ->assertSee('Payout history approved')
            ->assertSee('Payout history paid')
            ->assertSee('Payout request paid.');
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $requestId))
            ->assertSessionHasErrors(['payout' => 'This payout is already paid.']);

        $this->actingAs($ids['seller'])->post(route('seller.payouts.store'))
            ->assertSessionHasErrors(['payout' => 'There is no eligible payout amount.']);

        $rejectIds = $this->people();
        $this->order($rejectIds, $rejectIds['seller']->id, 'delivered', 'REJECT-ORDER-'.uniqid(), '12.00');
        $this->actingAs($rejectIds['seller'])->post(route('seller.payouts.store'))->assertRedirect();
        $rejectId = (int) DB::table('seller_payout_requests')->where('seller_id', $rejectIds['seller']->id)->value('id');
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.reject', $rejectId))->assertRedirect();
        $this->assertSame('rejected', DB::table('seller_payout_requests')->where('id', $rejectId)->value('status'));
        $this->actingAs($ids['admin'])->post(route('admin.seller_payouts.paid', $rejectId))
            ->assertSessionHasErrors('payout');

        $this->assertSame($earnings, DB::table('delivery_earning_operations')->count());
        $this->assertSame($wallets + 1, DB::table('wallet_transactions')->count());
        $this->assertSame(1, DB::table('wallet_transactions')->where('source', 'seller_payout:'.$requestId)->where('type', 'debit')->count());
        $this->assertSame('0.00', number_format((float) DB::table('wallets')->where('user_id', $ids['seller']->id)->value('amount'), 2, '.', ''));
        $this->assertSame(1, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$requestId)->where('entry_type', 'debit')->count());
        $this->assertSame(0, DB::table('settlement_entries')->where('reference', 'seller_payout:'.$rejectId)->count());
        $this->assertSame(0, DB::table('commission_histories')->where('order_id', $order)->count());
        $this->assertSame($collections, DB::table('courier_cod_collections')->count());
        $this->assertSame($remittances, DB::table('courier_cod_remittances')->count());
        if (Schema::hasTable('payments')) {
            $this->assertSame(0, DB::table('payments')->where('created_at', '>=', now()->subMinute())->count());
        }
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

            return User::findOrFail($id);
        };

        return [
            'seller' => $make('Payout Seller', 'seller'),
            'other' => $make('Other Seller', 'seller'),
            'customer' => $make('Payout Customer', 'customer'),
            'courier' => $make('Payout Courier', 'delivery_boy'),
            'admin' => $make('Payout Admin', 'admin'),
            'staff' => $make('Payout Staff', 'staff'),
        ];
    }

    private function order($ids, int $sellerId, string $status, string $code, string $profit): int
    {
        $stamp = now();
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $ids['customer']->id,
            'seller_id' => $sellerId,
            'code' => $code,
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => $status,
            'grand_total' => 10,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        DB::table('order_details')->insert([
            'order_id' => $orderId,
            'seller_id' => $sellerId,
            'quantity' => 1,
            'price' => 10,
            'payment_status' => 'unpaid',
            'delivery_status' => $status,
            'seller_profit_amount' => $profit,
            'source_seller_profit_amount' => '0.00',
            'admin_profit_amount' => '0.00',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return $orderId;
    }
}
