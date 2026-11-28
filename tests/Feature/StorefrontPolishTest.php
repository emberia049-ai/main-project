<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontPolishTest extends TestCase
{
    use DatabaseTransactions;

    public function test_store_partner_page_and_product_listing_render(): void
    {
        $seller = $this->seller();
        $slug = 'polish-store-'.uniqid();
        $this->actingAs($seller)->post(route('seller.onboarding.store.update'), [
            'name' => 'Polish Storefront',
            'slug' => $slug,
            'address' => '18 Mall Road',
            'phone' => '03001230000',
        ])->assertRedirect();
        auth()->logout();

        $shop = Shop::where('slug', $slug)->first();
        $this->assertNotNull($shop);

        $this->get(route('shop.visit', $slug))
            ->assertOk()
            ->assertSee('Polish Storefront', false)
            ->assertSee('Store Home', false)
            ->assertSee('All Products', false);

        $this->get(route('shop.visit.type', ['slug' => $slug, 'type' => 'all-products']))
            ->assertOk()
            ->assertSee('Polish Storefront', false)
            ->assertSee('All Products', false);

        $this->get(route('search'))
            ->assertOk()
            ->assertSee('All Products', false)
            ->assertSee('Brands', false);
    }

    public function test_cart_and_checkout_pages_render_for_the_customer(): void
    {
        $catalog = $this->listing();
        $customer = $catalog['customer'];

        $this->get(route('cart'))
            ->assertOk()
            ->assertSee('Cart', false)
            ->assertSee('Order Summary', false);

        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => $catalog['skin'],
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($customer)->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('Polish Catalog Lamp', false)
            ->assertSee('Cart total 250.00', false)
            ->assertSee('Cash on delivery', false)
            ->assertSee('Manual transfer', false);
    }

    public function test_order_history_and_detail_show_order_and_payment_status(): void
    {
        $catalog = $this->listing();
        $customer = $catalog['customer'];
        $this->actingAs($customer)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => $catalog['skin'],
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($customer)->post(route('customer.checkout.store'), [
            'name' => 'Polish Buyer',
            'phone' => '03007654321',
            'address' => '9 Link Road Lahore',
            'payment_method' => 'cash_on_delivery',
        ])->assertRedirect(route('customerorders.index'));

        $order = Order::where('user_id', $customer->id)->first();
        $this->assertNotNull($order);
        $this->assertSame('pending', $order->delivery_status);
        $this->assertSame('unpaid', $order->payment_status);

        $this->actingAs($customer)->get(route('customerorders.index'))
            ->assertOk()
            ->assertSee('Delivery Status', false)
            ->assertSee('Payment Status', false)
            ->assertSee('unpaid', false)
            ->assertSee('Pending', false);

        $this->actingAs($customer)->get(route('purchase_history.details', encrypt($order->id)))
            ->assertOk()
            ->assertSee('Polish Catalog Lamp', false)
            ->assertSee('Order Status', false)
            ->assertSee('Payment Status', false)
            ->assertSee('Pending', false)
            ->assertSee('unpaid', false);
    }

    public function test_product_detail_and_account_profile_use_storefront_shell(): void
    {
        $catalog = $this->listing();
        $product = \App\Models\Product::find($catalog['product']);
        $this->assertNotNull($product);

        $productResponse = $this->get(route('product', $product->slug))->assertOk();
        $productHtml = $productResponse->getContent();
        $this->assertTrue(
            str_contains($productHtml, 'Catalog/Product/Show') || str_contains($productHtml, 'Catalog\/Product\/Show')
        );
        $this->assertStringContainsString('Polish Catalog Lamp', $productHtml);

        $customer = $catalog['customer'];
        $profileResponse = $this->actingAs($customer)->get(route('profile'))->assertOk();
        $profileHtml = $profileResponse->getContent();
        $this->assertTrue(
            str_contains($profileHtml, 'Customer/Profile/Index') || str_contains($profileHtml, 'Customer\/Profile\/Index')
        );
        $this->assertStringContainsString('customerWorkspace', $profileHtml);
    }

    public function test_private_customer_pages_reject_other_users(): void
    {
        $catalog = $this->listing();
        $owner = $catalog['customer'];
        $this->actingAs($owner)->postJson('/cart/add', [
            'product_id' => $catalog['product'],
            'skin_code' => $catalog['skin'],
            'quantity' => 1,
        ])->assertOk();
        $this->actingAs($owner)->post(route('customer.checkout.store'), [
            'name' => 'Owner Buyer',
            'phone' => '03001110000',
            'address' => '2 Test Road',
        ])->assertRedirect();
        $order = Order::where('user_id', $owner->id)->first();

        $seller = User::find($catalog['seller']);
        $courier = $this->user('delivery_boy');
        $other = $this->user('customer');

        auth()->logout();
        $this->flushSession();
        $this->get(route('customer.checkout'))->assertRedirect(route('user.login'));
        $this->get(route('customerorders.index'))->assertRedirect(route('user.login'));
        $this->actingAs($seller)->get(route('customer.checkout'))->assertRedirect(route('user.login'));
        $this->actingAs($courier)->get(route('customerorders.index'))->assertRedirect(route('user.login'));
        $this->actingAs($other)->get(route('purchase_history.details', encrypt($order->id)))->assertNotFound();
    }

    private function seller(): User
    {
        $email = 'polish_seller_'.uniqid().'@test.com';
        $this->post(route('seller.onboarding.register.store'), [
            'name' => 'Polish Seller',
            'email' => $email,
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
            'seller_type' => 'store_partner',
        ])->assertRedirect();
        $user = User::where('email', $email)->first();
        auth()->logout();

        return $user;
    }

    private function user(string $type): User
    {
        return User::find(DB::table('users')->insertGetId([
            'name' => 'Polish '.$type,
            'email' => 'polish_'.$type.'_'.uniqid().'@test.com',
            'user_type' => $type,
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    private function listing(): array
    {
        $sellerId = DB::table('users')->insertGetId([
            'name' => 'Polish Listing Seller',
            'email' => 'polish_listing_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = $this->user('customer');
        $skin = 'POLISH-'.strtoupper(substr(uniqid(), -6));
        $productId = DB::table('products')->insertGetId([
            'name' => 'Polish Catalog Lamp',
            'slug' => 'polish-'.uniqid(),
            'user_id' => $sellerId,
            'added_by' => 'seller',
            'unit_price' => 250,
            'approved' => 1,
            'published' => 1,
            'auction_product' => 0,
            'digital' => 0,
        ]);
        DB::table('product_stocks')->insert([
            'product_id' => $productId,
            'sku' => 'PL'.substr(uniqid(), -4),
            'price' => 250,
            'qty' => 5,
        ]);
        DB::table('product_seller_map')->insert([
            'product_id' => $productId,
            'seller_id' => $sellerId,
            'source_seller_id' => $sellerId,
            'original_skin' => $skin,
            'store_merchandise_paisa' => 25000,
            'commercial_stock' => 5,
            'imported' => 1,
            'is_live' => 1,
            'lineage_depth' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'seller' => $sellerId,
            'customer' => $customer,
            'product' => $productId,
            'skin' => $skin,
        ];
    }
}
