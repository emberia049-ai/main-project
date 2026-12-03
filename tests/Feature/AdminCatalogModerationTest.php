<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCatalogModerationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $migration = require base_path('database/migrations/2026_11_24_170000_add_catalog_moderation_reasons.php');
        $migration->up();
        (require base_path('database/migrations/2026_11_28_120000_create_seller_kyc_documents.php'))->up();
        (require base_path('database/migrations/2026_11_28_140000_add_storage_disk_to_seller_kyc_documents.php'))->up();
    }

    public function test_admin_can_approve_and_reject_a_seller_with_a_required_reason(): void
    {
        $ids = $this->seedSeller();
        try {
            $admin = User::find($ids['admin']);
            $this->actingAs($admin)->from(route('admin.moderation.sellers'))->post(route('admin.moderation.sellers.decide', $ids['shop']), [
                'action' => 'reject',
            ])->assertRedirect(route('admin.moderation.sellers'))->assertSessionHasErrors('reason');
            $this->assertSame(0, (int) DB::table('shops')->where('id', $ids['shop'])->value('verification_status'));

            $this->actingAs($admin)->post(route('admin.moderation.sellers.decide', $ids['shop']), [
                'action' => 'reject',
                'reason' => 'Documents are incomplete',
            ])->assertRedirect();
            $shop = DB::table('shops')->where('id', $ids['shop'])->first();
            $this->assertSame(0, (int) $shop->verification_status);
            $this->assertSame('Documents are incomplete', $shop->profile_rejection_reason);
            $this->assertSame(1, DB::table('moderation_actions')->where('subject_type', 'shop')->where('subject_id', $ids['shop'])->where('action', 'rejected')->count());

            $this->actingAs($admin)->post(route('admin.moderation.sellers.decide', $ids['shop']), [
                'action' => 'approve',
            ])->assertStatus(422);
            $this->assertSame(0, (int) DB::table('shops')->where('id', $ids['shop'])->value('verification_status'));

            foreach (['government_id', 'business_registration'] as $documentType) {
                DB::table('seller_kyc_documents')->insert([
                    'seller_id' => $ids['seller'],
                    'document_type' => $documentType,
                    'original_name' => $documentType.'.pdf',
                    'storage_path' => $ids['seller'].'/'.$documentType.'.pdf',
                    'storage_disk' => 'seller_kyc',
                    'status' => 'approved',
                    'reviewed_by' => $ids['admin'],
                    'reviewed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->actingAs($admin)->post(route('admin.moderation.sellers.decide', $ids['shop']), [
                'action' => 'approve',
            ])->assertRedirect();
            $shop = DB::table('shops')->where('id', $ids['shop'])->first();
            $this->assertSame(1, (int) $shop->verification_status);
            $this->assertNull($shop->profile_rejection_reason);
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_non_admin_cannot_moderate_sellers_or_products(): void
    {
        $ids = $this->seedSeller();
        try {
            $seller = User::find($ids['seller']);
            $this->actingAs($seller)->post(route('admin.moderation.sellers.decide', $ids['shop']), [
                'action' => 'approve',
            ])->assertNotFound();
            $this->actingAs($seller)->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'approve',
            ])->assertNotFound();
            $this->assertSame(0, (int) DB::table('shops')->where('id', $ids['shop'])->value('verification_status'));
            $this->assertSame(0, (int) DB::table('products')->where('id', $ids['product'])->value('approved'));
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_category_mode_approves_a_product_without_a_product_commission_rate(): void
    {
        $ids = $this->seedSeller();
        try {
            $this->setSetting('vendor_commission_activation', '1');
            $this->setSetting('seller_commission_type', 'category_based');
            $before = $this->moneyCounts();
            $this->actingAs(User::find($ids['admin']))->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'approve',
            ])->assertRedirect();
            $product = DB::table('products')->where('id', $ids['product'])->first();
            $this->assertSame(1, (int) $product->approved);
            $this->assertNull($product->catalog_rejection_reason);
            $this->assertSame($before, $this->moneyCounts());
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_product_wise_mode_still_requires_a_product_commission_rate(): void
    {
        $ids = $this->seedSeller();
        try {
            $this->setSetting('vendor_commission_activation', '1');
            $this->setSetting('seller_commission_type', 'product_based');
            $admin = User::find($ids['admin']);
            $this->actingAs($admin)->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'approve',
            ])->assertStatus(422);
            $this->assertSame(0, (int) DB::table('products')->where('id', $ids['product'])->value('approved'));

            DB::table('products')->where('id', $ids['product'])->update(['admin_commission_rate' => 12.5]);
            $this->actingAs($admin)->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'approve',
            ])->assertRedirect();
            $this->assertSame(1, (int) DB::table('products')->where('id', $ids['product'])->value('approved'));
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_admin_can_reject_publish_and_unpublish_a_product(): void
    {
        $ids = $this->seedSeller();
        try {
            $admin = User::find($ids['admin']);
            $this->actingAs($admin)->from(route('admin.moderation.products'))->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'reject',
            ])->assertRedirect(route('admin.moderation.products'))->assertSessionHasErrors('reason');
            $this->actingAs($admin)->post(route('admin.moderation.products.visibility', $ids['product']), [
                'published' => 1,
            ])->assertStatus(422);

            $this->actingAs($admin)->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'reject',
                'reason' => 'Listing photos are unclear',
            ])->assertRedirect();
            $product = DB::table('products')->where('id', $ids['product'])->first();
            $this->assertSame(0, (int) $product->approved);
            $this->assertSame(0, (int) $product->published);
            $this->assertSame('Listing photos are unclear', $product->catalog_rejection_reason);

            $this->setSetting('vendor_commission_activation', '1');
            $this->setSetting('seller_commission_type', 'category_based');
            $this->actingAs($admin)->post(route('admin.moderation.products.decide', $ids['product']), [
                'action' => 'approve',
            ])->assertRedirect();
            $this->actingAs($admin)->post(route('admin.moderation.products.visibility', $ids['product']), [
                'published' => 1,
            ])->assertRedirect();
            $this->assertSame(1, (int) DB::table('products')->where('id', $ids['product'])->value('published'));
            $this->actingAs($admin)->post(route('admin.moderation.products.visibility', $ids['product']), [
                'published' => 0,
            ])->assertRedirect();
            $this->assertSame(0, (int) DB::table('products')->where('id', $ids['product'])->value('published'));
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_seller_sees_pending_approved_and_rejected_without_audit_internals(): void
    {
        $ids = $this->seedSeller();
        try {
            DB::table('shops')->where('id', $ids['shop'])->update([
                'verification_status' => 0,
                'profile_rejection_reason' => 'Shop documents are incomplete',
            ]);
            DB::table('products')->where('id', $ids['product'])->update([
                'approved' => 0,
                'catalog_rejection_reason' => 'Listing photos are unclear',
            ]);
            DB::table('moderation_actions')->insert([
                'actor_user_id' => $ids['admin'],
                'subject_type' => 'product',
                'subject_id' => $ids['product'],
                'action' => 'rejected',
                'reason' => 'Listing photos are unclear',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->setSetting('product_approve_by_admin', '1');

            $response = $this->actingAs(User::find($ids['seller']))->get(route('seller.products'));
            $response->assertOk();
            $response->assertSee('Shop documents are incomplete', false);
            $response->assertSee('Listing photos are unclear', false);
            $response->assertSee('rejected', false);
            $response->assertDontSee('actor_user_id', false);
            $response->assertDontSee('moderation_actions', false);
        } finally {
            $this->cleanup($ids);
        }
    }

    public function test_admin_moderation_screens_show_decisions(): void
    {
        $ids = $this->seedSeller();
        try {
            $admin = User::find($ids['admin']);
            DB::table('shops')->where('id', $ids['shop'])->update(['name' => 'Visible Moderation Shop']);
            $this->actingAs($admin)->get(route('admin.moderation.sellers'))->assertOk()->assertSee('Visible Moderation Shop', false)->assertSee('required', false);
            $this->actingAs($admin)->get(route('admin.moderation.products'))->assertOk()->assertSee('Moderation Offer', false)->assertSee('required', false);
        } finally {
            $this->cleanup($ids);
        }
    }

    private function seedSeller(): array
    {
        $stamp = now();
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Moderation Seller',
            'email' => 'moderation_seller_' . uniqid() . '@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'serial_no' => random_int(1000, 9999),
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $adminId = DB::table('users')->insertGetId([
            'name' => 'Moderation Admin',
            'email' => 'moderation_admin_' . uniqid() . '@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => $stamp,
            'created_at' => $stamp,
            'updated_at' => $stamp,
        ]);
        $shopId = DB::table('shops')->insertGetId([
            'user_id' => $sellerId,
            'name' => 'Moderation Shop ' . uniqid(),
            'verification_status' => 0,
            'commission_percentage' => 0,
            'commission_type' => 'percentage',
        ]);
        $productId = DB::table('products')->insertGetId([
            'name' => 'Moderation Offer ' . uniqid(),
            'slug' => 'moderation-offer-' . uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => 1000,
            'approved' => 0,
            'published' => 0,
            'auction_product' => 0,
            'digital' => 0,
            'wholesale_product' => 0,
            'admin_commission_rate' => null,
        ]);

        return ['seller' => $sellerId, 'admin' => $adminId, 'shop' => $shopId, 'product' => $productId];
    }

    private function cleanup(array $ids): void
    {
        DB::table('seller_kyc_documents')->where('seller_id', $ids['seller'])->delete();
        DB::table('moderation_actions')->whereIn('subject_id', [$ids['shop'], $ids['product']])->delete();
        DB::table('products')->where('id', $ids['product'])->delete();
        DB::table('shops')->where('id', $ids['shop'])->delete();
        DB::table('users')->whereIn('id', [$ids['seller'], $ids['admin']])->delete();
    }

    private function setSetting(string $type, string $value): void
    {
        DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value]);
        Cache::forget('business_settings');
    }

    private function moneyCounts(): array
    {
        return [
            'wallets' => DB::table('wallets')->count(),
            'earnings' => DB::table('delivery_earning_operations')->count(),
            'collections' => DB::table('courier_cod_collections')->count(),
            'remittances' => DB::table('courier_cod_remittances')->count(),
        ];
    }
}
