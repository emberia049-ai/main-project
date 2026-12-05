<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CommerceE2eFixtureService
{
    public const SELLER_EMAIL = 'e2e-seller@bighouz.test';

    public const CUSTOMER_EMAIL = 'e2e-customer@bighouz.test';

    public const SELLER_PASSWORD = 'E2eSeller!2026';

    public const CHECKOUT_SKIN = 'E2E-CHECKOUT-SKIN';

    public const CHECKOUT_PRODUCT_NAME = 'E2E Checkout Lamp';

    public static function sellerEmailForWorker(int $worker): string
    {
        return $worker === 0 ? self::SELLER_EMAIL : "e2e-seller-w{$worker}@bighouz.test";
    }

    public static function customerEmailForWorker(int $worker): string
    {
        return $worker === 0 ? self::CUSTOMER_EMAIL : "e2e-customer-w{$worker}@bighouz.test";
    }

    public function prepare(): array
    {
        return $this->prepareWorker(0, true);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function prepareAllWorkers(int $workers): array
    {
        $workers = max(1, min(8, $workers));
        $rows = [];
        for ($i = 0; $i < $workers; $i++) {
            $rows[] = $this->prepareWorker($i, true);
        }

        return $rows;
    }

    public function prepareWorker(int $workerIndex, bool $withCheckout = false): array
    {
        if (! $this->allowed()) {
            return ['enabled' => false, 'worker' => $workerIndex];
        }

        $this->ensureKycStorage();

        $stamp = now();
        $sellerEmail = self::sellerEmailForWorker($workerIndex);

        $seller = User::firstOrNew(['email' => $sellerEmail]);
        $seller->name = 'E2E Seller W'.$workerIndex;
        $seller->user_type = 'seller';
        $seller->seller_type = 'store_partner';
        $seller->banned = 0;
        $seller->email_verified_at = $stamp;
        $seller->password = Hash::make(self::SELLER_PASSWORD);
        if (! $seller->serial_no) {
            $seller->serial_no = random_int(1000, 9999);
        }
        $seller->save();

        $shopId = (int) DB::table('shops')->where('user_id', $seller->id)->value('id');
        if ($shopId === 0) {
            $shopId = DB::table('shops')->insertGetId([
                'user_id' => $seller->id,
                'name' => 'E2E Seller Shop W'.$workerIndex,
                'verification_status' => 0,
                'commission_percentage' => 0,
                'commission_type' => 'percentage',
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        $customerEmail = self::customerEmailForWorker($workerIndex);
        $customerId = (int) DB::table('users')->where('email', $customerEmail)->value('id');
        if ($customerId === 0) {
            $customerId = DB::table('users')->insertGetId([
                'name' => 'E2E Customer W'.$workerIndex,
                'email' => $customerEmail,
                'user_type' => 'customer',
                'banned' => 0,
                'email_verified_at' => $stamp,
                'password' => Hash::make(self::SELLER_PASSWORD),
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        $code = $workerIndex === 0
            ? 'E2E-PAYOUT-'.date('Ymd')
            : 'E2E-PAYOUT-W'.$workerIndex.'-'.date('Ymd');
        $fixtureOrder = DB::table('orders')->where('code', $code)
            ->where('seller_id', $seller->id)->where('user_id', $customerId);
        $orderId = (int) $fixtureOrder->value('id');
        if ($orderId === 0) {
            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $customerId,
                'seller_id' => $seller->id,
                'code' => $code,
                'payment_status' => 'paid',
                'payment_type' => 'cash_on_delivery',
                'delivery_status' => 'delivered',
                'grand_total' => 40,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
            DB::table('order_details')->insert([
                'order_id' => $orderId,
                'seller_id' => $seller->id,
                'quantity' => 1,
                'price' => 40,
                'payment_status' => 'paid',
                'delivery_status' => 'delivered',
                'seller_profit_amount' => '40.00',
                'source_seller_profit_amount' => '0.00',
                'admin_profit_amount' => '0.00',
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        } else {
            $fixtureOrder->update(['payment_status' => 'paid']);
            DB::table('order_details')->where('order_id', $orderId)
                ->where('seller_id', $seller->id)->update(['payment_status' => 'paid']);
        }

        if (Schema::hasTable('seller_kyc_documents')) {
            DB::table('seller_kyc_documents')
                ->where('seller_id', $seller->id)
                ->where('document_type', 'government_id')
                ->where('status', 'pending')
                ->delete();
        }

        if (Schema::hasTable('seller_payout_requests')) {
            DB::table('seller_payout_requests')
                ->where('seller_id', $seller->id)
                ->whereIn('status', ['pending', 'approved'])
                ->delete();
        }

        $checkoutCartId = null;
        if ($withCheckout) {
            $checkout = $this->ensureCheckoutListing((int) $seller->id, $customerId, $stamp, $workerIndex);
            $checkoutCartId = $checkout['cart_id'];
        }

        return [
            'enabled' => true,
            'worker' => $workerIndex,
            'seller_email' => $sellerEmail,
            'customer_email' => $customerEmail,
            'seller_id' => $seller->id,
            'shop_id' => $shopId,
            'payout_eligible' => '40.00',
            'checkout_skin' => $this->checkoutSkinForWorker($workerIndex),
            'checkout_product' => self::CHECKOUT_PRODUCT_NAME,
            'checkout_cart_id' => $checkoutCartId,
            'marker' => Str::uuid()->toString(),
        ];
    }

    private function checkoutSkinForWorker(int $workerIndex): string
    {
        return $workerIndex === 0 ? self::CHECKOUT_SKIN : self::CHECKOUT_SKIN.'-W'.$workerIndex;
    }

    private function ensureCheckoutListing(int $sellerId, int $customerId, $stamp, int $workerIndex): array
    {
        $slug = $workerIndex === 0 ? 'e2e-checkout-lamp' : 'e2e-checkout-lamp-w'.$workerIndex;
        $skin = $this->checkoutSkinForWorker($workerIndex);

        $productId = (int) DB::table('products')->where('slug', $slug)->value('id');
        if ($productId === 0) {
            $productId = DB::table('products')->insertGetId([
                'name' => self::CHECKOUT_PRODUCT_NAME,
                'slug' => $slug,
                'user_id' => $sellerId,
                'added_by' => 'seller',
                'unit_price' => 99,
                'approved' => 1,
                'published' => 1,
                'auction_product' => 0,
                'digital' => 0,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
            DB::table('product_stocks')->insert([
                'product_id' => $productId,
                'sku' => 'E2E-CHK-W'.$workerIndex,
                'price' => 99,
                'qty' => 50,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        $mapId = (int) DB::table('product_seller_map')
            ->where('seller_id', $sellerId)
            ->where('original_skin', $skin)
            ->value('id');
        if ($mapId === 0) {
            $mapId = DB::table('product_seller_map')->insertGetId([
                'product_id' => $productId,
                'seller_id' => $sellerId,
                'source_seller_id' => $sellerId,
                'original_skin' => $skin,
                'store_merchandise_paisa' => 9900,
                'commercial_stock' => 50,
                'imported' => 1,
                'is_live' => 1,
                'lineage_depth' => 1,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        DB::table('carts')->where('user_id', $customerId)->delete();

        $cartId = DB::table('carts')->insertGetId([
            'user_id' => $customerId,
            'product_id' => $productId,
            'owner_id' => $customerId,
            'skin_code' => $skin,
            'quantity' => 1,
            'price' => 99,
            'status' => 'active',
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);

        return ['cart_id' => $cartId, 'map_id' => $mapId];
    }

    private function allowed(): bool
    {
        if (! config('commerce.e2e_fixtures')) {
            return false;
        }

        return app()->environment(['local', 'testing']);
    }

    private function ensureKycStorage(): void
    {
        app(SellerKycWorkflow::class)->ensureTable();

        $root = storage_path('app/seller-kyc');
        if (! is_dir($root)) {
            mkdir($root, 0755, true);
        }
    }
}
