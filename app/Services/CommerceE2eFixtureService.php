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

    public const SELLER_PASSWORD = 'E2eSeller!2026';

    public function prepare(): array
    {
        if (! $this->allowed()) {
            return ['enabled' => false];
        }

        $this->ensureKycStorage();

        $stamp = now();

        $seller = User::firstOrNew(['email' => self::SELLER_EMAIL]);
        $seller->name = 'E2E Seller';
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
                'name' => 'E2E Seller Shop',
                'verification_status' => 0,
                'commission_percentage' => 0,
                'commission_type' => 'percentage',
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        $customerId = (int) DB::table('users')->where('email', 'e2e-customer@bighouz.test')->value('id');
        if ($customerId === 0) {
            $customerId = DB::table('users')->insertGetId([
                'name' => 'E2E Customer',
                'email' => 'e2e-customer@bighouz.test',
                'user_type' => 'customer',
                'banned' => 0,
                'email_verified_at' => $stamp,
                'password' => Hash::make(self::SELLER_PASSWORD),
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
        }

        $code = 'E2E-PAYOUT-'.date('Ymd');
        $orderId = (int) DB::table('orders')->where('code', $code)->value('id');
        if ($orderId === 0) {
            $orderId = DB::table('orders')->insertGetId([
                'user_id' => $customerId,
                'seller_id' => $seller->id,
                'code' => $code,
                'payment_status' => 'unpaid',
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
                'payment_status' => 'unpaid',
                'delivery_status' => 'delivered',
                'seller_profit_amount' => '40.00',
                'source_seller_profit_amount' => '0.00',
                'admin_profit_amount' => '0.00',
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ]);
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

        return [
            'enabled' => true,
            'seller_email' => self::SELLER_EMAIL,
            'seller_id' => $seller->id,
            'shop_id' => $shopId,
            'payout_eligible' => '40.00',
            'marker' => Str::uuid()->toString(),
        ];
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