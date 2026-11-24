<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrandPartnerPortalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_brand_partner_manages_only_their_products_and_canonical_attributes(): void
    {
        $people = $this->people();
        $this->actingAs($people['brand'])->post(route('seller.brand.products.store'), [
            'name' => 'Brand Panel',
            'unit' => 'piece',
            'description' => 'Outdoor panel',
        ])->assertRedirect();

        $productId = (int) DB::table('products')->where('user_id', $people['brand']->id)->where('name', 'Brand Panel')->value('id');
        $this->assertSame(0, (int) DB::table('products')->where('id', $productId)->value('approved'));
        $this->assertSame('Outdoor panel', DB::table('product_translations')->where('product_id', $productId)->where('lang', 'en')->value('description'));

        $this->actingAs($people['brand'])->get(route('seller.brand.products.index'))
            ->assertOk()
            ->assertSee('Brand product '.$productId.' Brand Panel pending', false)
            ->assertSee('Moderation status pending', false);
        $this->actingAs($people['brand'])->get(route('seller.brand.products.attributes', $productId))
            ->assertOk()
            ->assertSee('Canonical name Brand Panel', false)
            ->assertSee('Canonical unit piece', false);

        $this->actingAs($people['brand'])->post(route('seller.brand.products.attributes.update', $productId), [
            'name' => 'Brand Panel XL',
            'unit' => 'set',
            'description' => 'Updated panel',
            'category_id' => '',
        ])->assertRedirect(route('seller.brand.products.attributes', $productId))->assertSessionHas('success', 'Canonical attributes saved.');
        $this->actingAs($people['brand'])->get(route('seller.brand.products.attributes', $productId))
            ->assertOk()
            ->assertSee('Canonical name Brand Panel XL', false)
            ->assertSee('Canonical description Updated panel', false)
            ->assertSee('Moderation status pending', false);

        $this->actingAs($people['brand'])->from(route('seller.brand.products.attributes', $productId))
            ->post(route('seller.brand.products.attributes.update', $productId), [
                'name' => 'Brand Panel XL',
                'unit' => 'set',
                'category_id' => 999999,
            ])->assertSessionHasErrors('category');

        $this->actingAs($people['otherBrand'])->get(route('seller.brand.products.attributes', $productId))->assertNotFound();
        $this->actingAs($people['otherBrand'])->post(route('seller.brand.products.attributes.update', $productId), [
            'name' => 'Taken',
            'unit' => 'set',
        ])->assertNotFound();
        $this->assertSame('Brand Panel XL', DB::table('products')->where('id', $productId)->value('name'));
    }

    public function test_customers_create_inquiries_and_the_brand_responds(): void
    {
        $people = $this->people();
        $productId = $this->product($people['brand']->id, 'Inquiry Panel', 1, 1);
        $closedId = $this->product($people['brand']->id, 'Closed Panel', 0, 0);

        $this->actingAs($people['customer'])->post(route('customer.brand_inquiries.store'), [
            'product' => $closedId,
            'quantity' => 2,
            'contact' => 'buyer@example.com',
            'required_date' => '2026-12-01',
        ])->assertSessionHasErrors('product');

        $this->actingAs($people['customer'])->post(route('customer.brand_inquiries.store'), [
            'product' => $productId,
            'quantity' => 4,
            'contact' => 'buyer@example.com',
            'required_date' => '2026-12-01',
            'note' => 'Need a pallet',
        ])->assertRedirect()->assertSessionHas('success', 'B2B inquiry sent.');

        $inquiryId = (int) DB::table('product_queries')->where('product_id', $productId)->value('id');
        $this->actingAs($people['customer'])->get(route('customer.brand_inquiries.show', $inquiryId))
            ->assertOk()
            ->assertSee('B2B inquiry sent.', false)
            ->assertSee('Quantity 4', false)
            ->assertSee('No inquiry response.', false);
        $this->actingAs($people['other'])->get(route('customer.brand_inquiries.show', $inquiryId))->assertNotFound();

        $this->actingAs($people['brand'])->get(route('seller.brand.inquiries.index', ['q' => 'Inquiry Panel']))
            ->assertOk()
            ->assertSee('Brand inquiry '.$inquiryId.' Inquiry Panel open', false);
        $this->actingAs($people['brand'])->post(route('seller.brand.inquiries.reply', $inquiryId), [
            'reply' => 'We can supply next week',
        ])->assertRedirect(route('seller.brand.inquiries.show', $inquiryId));
        $this->actingAs($people['brand'])->get(route('seller.brand.inquiries.show', $inquiryId))
            ->assertOk()
            ->assertSee('Inquiry response saved.', false)
            ->assertSee('Inquiry response We can supply next week', false);
        $this->actingAs($people['brand'])->post(route('seller.brand.inquiries.reply', $inquiryId), [
            'reply' => 'A second reply',
        ])->assertSessionHasErrors('reply');
        $this->actingAs($people['customer'])->get(route('customer.brand_inquiries.show', $inquiryId))
            ->assertSee('Inquiry response We can supply next week', false);
        $this->actingAs($people['otherBrand'])->get(route('seller.brand.inquiries.show', $inquiryId))->assertNotFound();
    }

    public function test_admin_sees_brand_activity_and_inquiries_and_others_are_blocked(): void
    {
        $people = $this->people();
        $productId = $this->product($people['brand']->id, 'Visible Brand Product', 1, 1);
        $sellerProduct = $this->product($people['seller']->id, 'Seller Only Product', 1, 1);
        $inquiryId = DB::table('product_queries')->insertGetId([
            'customer_id' => $people['customer']->id,
            'seller_id' => $people['brand']->id,
            'product_id' => $productId,
            'question' => "Quantity 1\nContact desk@example.com\nRequired date 2026-12-02\nNote None",
            'reply' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('product_queries')->insert([
            'customer_id' => $people['customer']->id,
            'seller_id' => $people['seller']->id,
            'product_id' => $sellerProduct,
            'question' => 'Seller catalog question',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($people['admin'])->get(route('admin.brand_partners.index', ['q' => 'Portal Brand']))
            ->assertOk()
            ->assertSee('Brand partner '.$people['brand']->id.' Portal Brand products 1 pending 0 inquiries 1', false)
            ->assertDontSee('Portal Seller', false);
        $this->actingAs($people['admin'])->get(route('admin.brand_inquiries.index', ['q' => 'Visible Brand Product']))
            ->assertOk()
            ->assertSee('Brand inquiry '.$inquiryId.' Portal Brand Visible Brand Product open', false)
            ->assertDontSee('Seller catalog question', false);
        $this->actingAs($people['admin'])->get(route('admin.brand_inquiries.show', $inquiryId))
            ->assertOk()
            ->assertSee('Brand Portal Brand', false)
            ->assertSee('Inquiry detail Quantity 1', false);

        $this->actingAs($people['staff'])->get(route('admin.brand_partners.index'))->assertNotFound();
        $this->actingAs($people['brand'])->get(route('admin.brand_inquiries.index'))->assertNotFound();
        $this->actingAs($people['seller'])->get(route('seller.brand.products.index'))->assertNotFound();
        $this->actingAs($people['customer'])->get(route('seller.brand.inquiries.index'))->assertNotFound();
        $this->actingAs($people['seller'])->post(route('customer.brand_inquiries.store'), [
            'product' => $productId,
            'quantity' => 1,
            'contact' => 'seller@example.com',
            'required_date' => '2026-12-03',
        ])->assertRedirect(route('user.login'));
    }

    public function test_moderation_still_gates_brand_products_and_no_settlement_is_created(): void
    {
        $people = $this->people();
        $before = $this->moneyCounts();
        $settings = $this->settings();
        try {
            $this->setSetting('vendor_commission_activation', '1');
            $this->setSetting('seller_commission_type', 'category_based');
            $this->actingAs($people['brand'])->post(route('seller.brand.products.store'), [
                'name' => 'Moderated Brand Product',
                'unit' => 'piece',
            ])->assertSessionHas('success', 'Brand product created.');
            $productId = (int) DB::table('products')->where('name', 'Moderated Brand Product')->value('id');
            $this->assertSame(0, (int) DB::table('products')->where('id', $productId)->value('unit_price'));
            $this->assertSame(0, (int) DB::table('products')->where('id', $productId)->value('published'));

            $this->actingAs($people['admin'])->post(route('admin.moderation.products.decide', $productId), [
                'action' => 'approve',
            ])->assertRedirect();
            $this->assertSame(1, (int) DB::table('products')->where('id', $productId)->value('approved'));

            $this->actingAs($people['brand'])->post(route('seller.brand.products.attributes.update', $productId), [
                'name' => 'Moderated Brand Product',
                'unit' => 'carton',
                'description' => 'Needs review again',
            ])->assertSessionHas('success', 'Canonical attributes saved.');
            $product = DB::table('products')->where('id', $productId)->first();
            $this->assertSame(0, (int) $product->approved);
            $this->assertSame(0, (int) $product->published);
            $this->assertSame(0, (int) $product->unit_price);
            $this->assertSame('carton', $product->unit);
            $this->assertSame($before, $this->moneyCounts());
        } finally {
            $this->restoreSettings($settings);
        }
    }

    private function people(): array
    {
        $stamp = now();
        $make = function (string $name, string $type, ?string $sellerType = null) use ($stamp) {
            $row = [
                'name' => $name,
                'email' => strtolower(str_replace(' ', '_', $name)).'_'.uniqid().'@test.com',
                'user_type' => $type,
                'banned' => 0,
                'email_verified_at' => $stamp,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ];
            if ($sellerType) {
                $row['seller_type'] = $sellerType;
            }
            $id = DB::table('users')->insertGetId($row);

            return User::findOrFail($id);
        };

        return [
            'brand' => $make('Portal Brand', 'seller', 'brand_partner'),
            'otherBrand' => $make('Portal Other Brand', 'seller', 'brand_partner'),
            'seller' => $make('Portal Seller', 'seller', 'seller_partner'),
            'customer' => $make('Portal Customer', 'customer'),
            'other' => $make('Portal Other', 'customer'),
            'admin' => $make('Portal Admin', 'admin'),
            'staff' => $make('Portal Staff', 'staff'),
        ];
    }

    private function product(int $userId, string $name, int $approved, int $published): int
    {
        return DB::table('products')->insertGetId([
            'name' => $name,
            'slug' => 'brand-'.uniqid(),
            'user_id' => $userId,
            'added_by' => 'seller',
            'unit_price' => 0,
            'approved' => $approved,
            'published' => $published,
            'auction_product' => 0,
            'digital' => 0,
            'wholesale_product' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function settings(): array
    {
        return [
            'vendor_commission_activation' => DB::table('business_settings')->where('type', 'vendor_commission_activation')->value('value'),
            'seller_commission_type' => DB::table('business_settings')->where('type', 'seller_commission_type')->value('value'),
        ];
    }

    private function setSetting(string $type, string $value): void
    {
        DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value]);
        Cache::forget('business_settings');
    }

    private function restoreSettings(array $settings): void
    {
        foreach ($settings as $type => $value) {
            if ($value === null) {
                DB::table('business_settings')->where('type', $type)->delete();
            } else {
                DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value]);
            }
        }
        Cache::forget('business_settings');
    }

    private function moneyCounts(): array
    {
        return [
            'wallets' => DB::table('wallets')->count(),
            'transactions' => DB::table('wallet_transactions')->count(),
            'earnings' => DB::table('delivery_earning_operations')->count(),
            'histories' => DB::table('commission_histories')->count(),
            'payouts' => DB::table('seller_payout_requests')->count(),
            'collections' => DB::table('courier_cod_collections')->count(),
        ];
    }
}
