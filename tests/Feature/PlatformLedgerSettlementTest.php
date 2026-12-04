<?php

namespace Tests\Feature;

use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\User;
use App\Services\CommissionResolverService;
use App\Services\DeliveryEarning;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlatformLedgerSettlementTest extends TestCase
{
    public function test_platform_ledger_releases_paid_delivered_once(): void
    {
        $ids = $this->seedLine(0);
        try {
            $fee = app(CommissionResolverService::class)->platformFeeMinor(
                Product::find($ids['product']),
                $ids['source'],
                1000000,
                1
            );
            $this->assertSame(100000, $fee);

            $store = User::find($ids['store']);
            $service = new DeliveryEarning();
            $service->deliver($ids['order'], $store);

            $this->assertSame(150000, $this->minor($ids['order'], $ids['store']));
            $this->assertSame(900000, $this->minor($ids['order'], $ids['source']));
            $this->assertSame(100000, $this->minor($ids['order'], $ids['admin']));
            $this->assertSame('11500.00', number_format((float) DB::table('wallets')->whereIn('user_id', [$ids['admin'], $ids['store'], $ids['source']])->sum('amount'), 2, '.', ''));
            $this->assertSame(3, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());

            $service->deliver($ids['order'], $store);
            $service->releaseDetail($ids['order'], $ids['detail'], $store);
            $this->assertSame(3, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
            $this->assertSame(3, DB::table('wallet_transactions')->where('order_id', $ids['order'])->count());

            $saved = OrderDetail::find($ids['detail']);
            $this->assertSame('1500.00', (string) $saved->seller_profit_amount);
            $this->assertSame('9000.00', (string) $saved->source_seller_profit_amount);
            $this->assertSame('1000.00', (string) $saved->admin_profit_amount);
            $this->assertSame('500.00', number_format((float) $saved->tax, 2, '.', ''));
            $this->assertSame('80.00', number_format((float) $saved->shipping_cost, 2, '.', ''));
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_discount_eats_store_margin_and_unpaid_delivery_releases_on_payment(): void
    {
        $ids = $this->seedLine(200);
        try {
            DB::table('orders')->where('id', $ids['order'])->update(['payment_status' => 'unpaid']);
            DB::table('order_details')->where('id', $ids['detail'])->update(['delivery_status' => 'delivered']);

            $store = User::find($ids['store']);
            $service = new DeliveryEarning();
            $service->deliver($ids['order'], $store);
            $this->assertSame(0, DB::table('wallets')->whereIn('user_id', [$ids['admin'], $ids['store'], $ids['source']])->count());

            DB::table('orders')->where('id', $ids['order'])->update(['payment_status' => 'paid']);
            $service->releaseDetail($ids['order'], $ids['detail'], $store);
            $service->releaseDetail($ids['order'], $ids['detail'], $store);

            $this->assertSame(130000, $this->minor($ids['order'], $ids['store']));
            $this->assertSame(900000, $this->minor($ids['order'], $ids['source']));
            $this->assertSame(100000, $this->minor($ids['order'], $ids['admin']));
            $this->assertSame(3, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_seller_paid_mark_releases_delivered_unpaid_line_once(): void
    {
        $ids = $this->seedLine(0);
        try {
            DB::table('orders')->where('id', $ids['order'])->update(['payment_status' => 'unpaid']);
            DB::table('order_details')->where('id', $ids['detail'])->update([
                'delivery_status' => 'delivered',
                'payment_status' => 'unpaid',
            ]);
            if (Schema::hasColumn('orders', 'commission_calculated')) {
                DB::table('orders')->where('id', $ids['order'])->update(['commission_calculated' => 1]);
            }
            DB::table('users')->where('id', $ids['store'])->update(['email_verified_at' => now(), 'banned' => 0]);

            // Manual COD confirmation now requires matching courier collection evidence.
            $courierId = DB::table('users')->insertGetId([
                'name' => 'Ledger Courier',
                'email' => 'ledger_courier_' . uniqid() . '@test.com',
                'user_type' => 'delivery_boy',
                'banned' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $ids['courier'] = $courierId;
            DB::table('orders')->where('id', $ids['order'])->update([
                'payment_status' => 'unpaid',
                'grand_total' => 11500,
                'assign_delivery_boy' => $courierId,
            ]);
            DB::table('courier_cod_collections')->insert([
                'order_id' => $ids['order'],
                'delivery_boy_id' => $courierId,
                'amount' => 11500,
                'reference' => 'cod_' . uniqid(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->assertSame(0, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());

            $seller = User::findOrFail($ids['store']);
            $pay = fn () => $this->actingAs($seller)->post(route('seller.orders.update_payment_status'), [
                'order_id' => $ids['order'],
                'status' => 'paid',
            ]);
            $pay()->assertOk();
            $count = DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count();
            $this->assertGreaterThan(0, $count);
            $pay()->assertOk();
            $this->assertSame($count, DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->count());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_wallet_balances_reconcile_to_the_earning_ledger(): void
    {
        $ids = $this->seedLine(0);
        try {
            DB::table('orders')->where('id', $ids['order'])->update(['payment_status' => 'paid', 'grand_total' => 11500]);

            (new DeliveryEarning())->deliver($ids['order'], User::find($ids['store']));

            $ledger = DB::table('delivery_earning_operations')
                ->where('order_id', $ids['order'])
                ->selectRaw('beneficiary_user_id, SUM(amount_minor) AS total_minor')
                ->groupBy('beneficiary_user_id')
                ->pluck('total_minor', 'beneficiary_user_id');

            $this->assertGreaterThan(0, $ledger->count());
            foreach ($ledger as $userId => $totalMinor) {
                $walletMinor = (int) round(((float) DB::table('wallets')->where('user_id', $userId)->value('amount')) * 100);
                $this->assertSame((int) $totalMinor, $walletMinor, "Wallet for user {$userId} must equal its earning ledger");
            }

            $ledgerSum = (int) DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->sum('amount_minor');
            $paidMinor = (int) round(((float) DB::table('orders')->where('id', $ids['order'])->value('grand_total')) * 100);
            $this->assertSame($paidMinor, $ledgerSum, 'Earning ledger must conserve the paid order total');
        } finally {
            $this->cleanup($ids);
        }
    }

    private function seedLine(float $couponRupees): array
    {
        $previous = [
            'vendor_commission_activation' => DB::table('business_settings')->where('type', 'vendor_commission_activation')->value('value'),
            'seller_commission_type' => DB::table('business_settings')->where('type', 'seller_commission_type')->value('value'),
        ];
        DB::table('business_settings')->updateOrInsert(['type' => 'vendor_commission_activation'], ['value' => '1']);
        DB::table('business_settings')->updateOrInsert(['type' => 'seller_commission_type'], ['value' => 'category_based']);
        Cache::forget('business_settings');

        $stamp = now();
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Ledger Admin',
            'email' => 'ledger_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $sourceId = DB::table('users')->insertGetId([
            'name' => 'Ledger Upstream',
            'email' => 'ledger_upstream_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $storeId = DB::table('users')->insertGetId([
            'name' => 'Ledger Store',
            'email' => 'ledger_store_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $categoryId = DB::table('categories')->insertGetId([
            'name' => 'Ledger Category ' . uniqid(),
            'slug' => 'ledger-category-' . uniqid(),
            'parent_id' => 0,
            'level' => 0,
            'commision_rate' => 10,
            'commission_rate_type' => 'percentage',
            'seller_commission_rate' => 0,
            'seller_commission_rate_type' => 'percentage',
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Ledger Offer ' . uniqid(),
            'slug' => 'ledger-offer-' . uniqid(),
            'user_id' => $sourceId,
            'category_id' => $categoryId,
            'added_by' => 'seller',
            'unit_price' => 11500,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
            'admin_commission_rate' => 0,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'user_id' => $storeId,
            'seller_id' => $storeId,
            'payment_status' => 'paid',
            'delivery_status' => 'pending',
            'payment_type' => 'cash_on_delivery',
            'coupon_discount' => $couponRupees,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $detailId = DB::table('order_details')->insertGetId([
            'order_id' => $orderId,
            'seller_id' => $storeId,
            'source_seller_id' => $sourceId,
            'product_id' => $productId,
            'quantity' => 1,
            'price' => 11500,
            'tax' => 500,
            'shipping_cost' => 80,
            'discount' => 0,
            'payment_status' => 'unpaid',
            'delivery_status' => 'pending',
            'upstream_merchandise_paisa' => 1000000,
            'store_merchandise_paisa' => 1150000,
            'seller_profit_amount' => '1.00',
            'source_seller_profit_amount' => '2.00',
            'admin_profit_amount' => '3.00',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        config(['commerce.earning_admin_user_id' => $adminId]);

        return [
            'admin' => $adminId,
            'source' => $sourceId,
            'store' => $storeId,
            'category' => $categoryId,
            'product' => $productId,
            'order' => $orderId,
            'detail' => $detailId,
            'settings' => $previous,
        ];
    }

    private function minor(int $orderId, int $userId): int
    {
        return (int) DB::table('delivery_earning_operations')
            ->where('order_id', $orderId)
            ->where('beneficiary_user_id', $userId)
            ->value('amount_minor');
    }

    private function cleanup(array $ids): void
    {
        $users = array_filter([$ids['admin'] ?? null, $ids['source'] ?? null, $ids['store'] ?? null, $ids['courier'] ?? null]);
        if (!empty($ids['order'])) {
            DB::table('courier_cod_collections')->where('order_id', $ids['order'])->delete();
            DB::table('delivery_earning_operations')->where('order_id', $ids['order'])->delete();
            DB::table('wallet_transactions')->where('order_id', $ids['order'])->delete();
        }
        if ($users) {
            DB::table('wallets')->whereIn('user_id', $users)->delete();
            DB::table('users')->whereIn('id', $users)->delete();
        }
        if (!empty($ids['detail'])) {
            DB::table('order_details')->where('id', $ids['detail'])->delete();
        }
        if (!empty($ids['order'])) {
            DB::table('orders')->where('id', $ids['order'])->delete();
        }
        if (!empty($ids['product'])) {
            DB::table('products')->where('id', $ids['product'])->delete();
        }
        if (!empty($ids['category'])) {
            DB::table('categories')->where('id', $ids['category'])->delete();
        }
        foreach ($ids['settings'] ?? [] as $type => $value) {
            if ($value === null) {
                DB::table('business_settings')->where('type', $type)->delete();
            } else {
                DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value]);
            }
        }
        Cache::forget('business_settings');
    }
}
