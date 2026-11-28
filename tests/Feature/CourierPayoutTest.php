<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CourierPayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_courier_sees_only_their_own_commission_ledger(): void
    {
        $ids = $this->people();
        $this->commission('25');
        $own = $this->order($ids, $ids['courier'], 'delivered', 'LEDGER-OWN-'.uniqid());
        $otherCode = 'LEDGER-OTHER-'.uniqid();
        $otherOrder = $this->order($ids, $ids['other'], 'delivered', $otherCode);
        $openCode = 'LEDGER-OPEN-'.uniqid();
        $this->order($ids, $ids['courier'], 'pending', $openCode);

        $this->actingAs($ids['courierUser'])->get(route('courier.payouts.ledger'))
            ->assertOk()
            ->assertSee('Commission order '.DB::table('orders')->where('id', $own)->value('code').' 25.00')
            ->assertSee('Eligible payout 25.00')
            ->assertDontSee('Commission order '.$otherCode)
            ->assertDontSee('Commission order '.$openCode);

        $this->actingAs($ids['otherUser'])->get(route('courier.payouts.ledger'))
            ->assertOk()
            ->assertSee('Commission order '.$otherCode.' 25.00')
            ->assertDontSee('Commission order '.DB::table('orders')->where('id', $own)->value('code'));

        $this->actingAs($ids['customer'])->get(route('courier.payouts.ledger'))->assertNotFound();
        $this->actingAs($ids['seller'])->get(route('courier.payouts.ledger'))->assertNotFound();
        $this->actingAs($ids['admin'])->get(route('courier.payouts.ledger'))->assertRedirect(route('user.login'));
        $this->assertSame(0, DB::table('courier_cod_collections')->whereIn('order_id', [$own, $otherOrder])->count());
    }

    public function test_pending_payouts_and_request_are_limited_to_the_courier(): void
    {
        $ids = $this->people();
        $this->commission('10');
        $this->order($ids, $ids['courier'], 'delivered', 'PAYOUT-OWN');

        $this->actingAs($ids['courierUser'])->get(route('courier.payouts.pending'))
            ->assertOk()
            ->assertSee('Eligible payout 10.00')
            ->assertSee('No pending payouts.');

        $this->actingAs($ids['otherUser'])->post(route('courier.payouts.store'))
            ->assertSessionHasErrors('payout');
        $this->assertSame(0, DB::table('courier_payout_requests')->where('delivery_boy_id', $ids['other'])->count());

        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'))
            ->assertRedirect(route('courier.payouts.pending'));

        $this->actingAs($ids['courierUser'])->get(route('courier.payouts.pending'))
            ->assertOk()
            ->assertSee('Pending payout 10.00 pending')
            ->assertSee('Eligible payout 0.00')
            ->assertSee('Payout history pending')
            ->assertSee('Payout request created.');

        $this->actingAs($ids['customer'])->post(route('courier.payouts.store'))->assertNotFound();
        $this->actingAs($ids['seller'])->post(route('courier.payouts.store'))->assertNotFound();
        $this->actingAs($ids['staff'])->post(route('courier.payouts.store'))->assertRedirect(route('user.login'));
    }

    public function test_courier_can_request_partial_payout_amount(): void
    {
        $ids = $this->people();
        $this->commission('20');
        $this->order($ids, $ids['courier'], 'delivered', 'PARTIAL-ONE');
        $this->order($ids, $ids['courier'], 'delivered', 'PARTIAL-TWO');

        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'), ['amount' => '25'])->assertRedirect();
        $amount = DB::table('courier_payout_requests')->where('delivery_boy_id', $ids['courier'])->value('amount');
        $this->assertSame('25.00', number_format((float) $amount, 2, '.', ''));

        $this->actingAs($ids['courierUser'])->get(route('courier.payouts.pending'))
            ->assertOk()
            ->assertSee('Pending payout 25.00 pending')
            ->assertSee('Eligible payout 15.00');
    }

    public function test_duplicate_and_ineligible_payout_requests_are_rejected(): void
    {
        $ids = $this->people();
        $this->commission('15');
        $order = $this->order($ids, $ids['courier'], 'delivered', 'DUP-ORDER');

        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'))->assertRedirect();
        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'))
            ->assertSessionHasErrors(['payout' => 'A payout request is already open.']);
        $this->assertSame(1, DB::table('courier_payout_requests')->where('delivery_boy_id', $ids['courier'])->count());

        $idle = $this->people();
        $this->actingAs($idle['courierUser'])->post(route('courier.payouts.store'))
            ->assertSessionHasErrors(['payout' => 'There is no eligible payout amount.']);
        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $order)->count());
        $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $order)->count());
        $this->assertSame(0, DB::table('commission_histories')->where('order_id', $order)->count());
    }

    public function test_admin_lists_filters_and_opens_only_authorized_detail(): void
    {
        $ids = $this->people();
        $this->commission('20');
        $this->order($ids, $ids['courier'], 'delivered', 'ADMIN-LIST');
        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('courier_payout_requests')->where('delivery_boy_id', $ids['courier'])->value('id');

        $this->actingAs($ids['admin'])->get(route('admin.courier_payouts.index', ['q' => 'Payout Courier', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Payout request '.$requestId)
            ->assertSee('Payout Courier')
            ->assertSee('20.00')
            ->assertSee('pending');

        $this->actingAs($ids['admin'])->get(route('admin.courier_payouts.index', ['status' => 'paid']))
            ->assertOk()
            ->assertDontSee('Payout request '.$requestId);

        $this->actingAs($ids['admin'])->get(route('admin.courier_payouts.index', ['status' => 'banana']))
            ->assertSessionHasErrors('status');

        $this->actingAs($ids['admin'])->get(route('admin.courier_payouts.show', $requestId))
            ->assertOk()
            ->assertSee('Courier Payout Courier')
            ->assertSee('Payout amount 20.00')
            ->assertSee('Payout status pending')
            ->assertSee('Payout history pending');

        $this->actingAs($ids['courierUser'])->get(route('admin.courier_payouts.show', $requestId))->assertNotFound();
        $this->actingAs($ids['customer'])->get(route('admin.courier_payouts.index'))->assertNotFound();
        $this->actingAs($ids['seller'])->get(route('admin.courier_payouts.show', $requestId))->assertNotFound();
        $this->actingAs($ids['staff'])->get(route('admin.courier_payouts.show', $requestId))->assertNotFound();
    }

    public function test_admin_transitions_reject_invalid_changes_and_debit_only_paid_payouts(): void
    {
        $ids = $this->people();
        $this->commission('30');
        $order = $this->order($ids, $ids['courier'], 'delivered', 'FLOW-ORDER');
        $collections = DB::table('courier_cod_collections')->count();
        $remittances = DB::table('courier_cod_remittances')->count();
        $boyPayments = Schema::hasTable('delivery_boy_payments') ? DB::table('delivery_boy_payments')->count() : 0;

        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'))->assertRedirect();
        $requestId = (int) DB::table('courier_payout_requests')->where('delivery_boy_id', $ids['courier'])->value('id');

        $this->actingAs($ids['courierUser'])->post(route('admin.courier_payouts.approve', $requestId))->assertNotFound();
        $this->actingAs($ids['staff'])->post(route('admin.courier_payouts.approve', $requestId))->assertNotFound();
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.paid', $requestId))
            ->assertSessionHasErrors(['payout' => 'That payout status change is not allowed.']);

        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.approve', $requestId))->assertRedirect();
        $this->assertSame('approved', DB::table('courier_payout_requests')->where('id', $requestId)->value('status'));
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.approve', $requestId))
            ->assertSessionHasErrors('payout');
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.reject', $requestId))
            ->assertSessionHasErrors(['payout' => 'That payout status change is not allowed.']);

        DB::table('wallets')->insert([
            'user_id' => $ids['courier'],
            'amount' => '30.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.paid', $requestId))->assertRedirect();
        $this->actingAs($ids['admin'])->get(route('admin.courier_payouts.show', $requestId))
            ->assertOk()
            ->assertSee('Payout status paid')
            ->assertSee('Payout history approved')
            ->assertSee('Payout history paid')
            ->assertSee('Payout request paid.');
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.paid', $requestId))
            ->assertSessionHasErrors(['payout' => 'This payout is already paid.']);

        $this->actingAs($ids['courierUser'])->post(route('courier.payouts.store'))
            ->assertSessionHasErrors(['payout' => 'There is no eligible payout amount.']);

        $rejectIds = $this->people();
        $this->order($rejectIds, $rejectIds['courier'], 'delivered', 'REJECT-ORDER');
        $this->actingAs($rejectIds['courierUser'])->post(route('courier.payouts.store'))->assertRedirect();
        $rejectId = (int) DB::table('courier_payout_requests')->where('delivery_boy_id', $rejectIds['courier'])->value('id');
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.reject', $rejectId))->assertRedirect();
        $this->assertSame('rejected', DB::table('courier_payout_requests')->where('id', $rejectId)->value('status'));
        $this->actingAs($ids['admin'])->post(route('admin.courier_payouts.paid', $rejectId))
            ->assertSessionHasErrors('payout');

        $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $order)->count());
        $this->assertSame(0, DB::table('wallet_transactions')->where('order_id', $order)->count());
        $this->assertSame(1, DB::table('wallet_transactions')->where('source', 'courier_payout:'.$requestId)->where('type', 'debit')->count());
        $this->assertSame('0.00', number_format((float) DB::table('wallets')->where('user_id', $ids['courier'])->value('amount'), 2, '.', ''));
        $this->assertSame(1, DB::table('settlement_entries')->where('reference', 'courier_payout:'.$requestId)->where('entry_type', 'debit')->count());
        $this->assertSame(0, DB::table('settlement_entries')->where('reference', 'courier_payout:'.$rejectId)->count());
        $this->assertSame(0, DB::table('commission_histories')->where('order_id', $order)->count());
        $this->assertSame($collections, DB::table('courier_cod_collections')->count());
        $this->assertSame($remittances, DB::table('courier_cod_remittances')->count());
        if (Schema::hasTable('delivery_boy_payments')) {
            $this->assertSame($boyPayments, DB::table('delivery_boy_payments')->count());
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

            return [$id, User::findOrFail($id)];
        };
        [$courier, $courierUser] = $make('Payout Courier', 'delivery_boy');
        [$other, $otherUser] = $make('Payout Other', 'delivery_boy');
        [, $customer] = $make('Payout Customer', 'customer');
        [, $seller] = $make('Payout Seller', 'seller');
        [, $admin] = $make('Payout Admin', 'admin');
        [, $staff] = $make('Payout Staff', 'staff');

        return compact('courier', 'courierUser', 'other', 'otherUser', 'customer', 'seller', 'admin', 'staff');
    }

    private function order(array $ids, int $courierId, string $status, string $code): int
    {
        $stamp = now();

        return DB::table('orders')->insertGetId([
            'user_id' => $ids['customer']->id,
            'seller_id' => $ids['seller']->id,
            'assign_delivery_boy' => $courierId,
            'code' => $code,
            'payment_status' => 'unpaid',
            'payment_type' => 'cash_on_delivery',
            'delivery_status' => $status,
            'grand_total' => 10,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
    }

    private function commission(string $amount): void
    {
        DB::table('business_settings')->updateOrInsert(
            ['type' => 'delivery_boy_commission'],
            ['value' => $amount]
        );
        Cache::forget('business_settings');
    }
}
