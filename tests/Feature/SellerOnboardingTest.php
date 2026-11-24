<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use App\Services\CatalogModeration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SellerOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_can_register_with_seller_role_and_is_guided_to_store_setup(): void
    {
        $email = 'onboarding_'.uniqid().'@test.com';

        $this->post(route('seller.onboarding.register.store'), [
            'name' => 'Naveed Seller',
            'email' => $email,
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
            'seller_type' => 'store_partner',
        ])->assertRedirect(route('seller.onboarding.store'));

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertSame('seller', $user->user_type);
        $this->assertSame('store_partner', $user->seller_type);
        $this->assertNull($user->shop);
        $this->assertAuthenticatedAs($user);

        $this->actingAs($user)->get(route('seller.dashboard'))
            ->assertRedirect(route('seller.onboarding.store'));

        $this->actingAs($user)->get(route('seller.onboarding.store'))
            ->assertOk()
            ->assertSee('Complete your store setup', false)
            ->assertSee('Profile incomplete', false)
            ->assertSee('Pending', false);
    }

    public function test_seller_can_create_and_update_only_their_own_store(): void
    {
        $seller = $this->registerSeller('seller_partner');
        $other = $this->registerSeller('brand_partner');
        $otherShop = $this->saveStore($other, 'Other Store '.uniqid(), 'other-store-'.uniqid());

        $this->actingAs($seller)->post(route('seller.onboarding.store.update'), [
            'name' => 'Naveed Tools',
            'address' => '12 Mall Road',
            'phone' => '03001234567',
        ])->assertRedirect(route('seller.onboarding.store'));

        $shop = $seller->fresh()->shop;
        $this->assertSame('Naveed Tools', $shop->name);
        $this->assertSame('naveed-tools', $shop->slug);
        $this->assertSame(0, (int) $shop->verification_status);

        $this->actingAs($seller)->post(route('seller.onboarding.store.update'), [
            'shop_id' => $otherShop->id,
            'name' => 'Taken Over',
            'address' => 'Nowhere',
            'phone' => '03000000000',
        ])->assertNotFound();
        $this->assertSame($otherShop->name, $otherShop->fresh()->name);

        $this->actingAs($seller)->post(route('seller.onboarding.store.update'), [
            'name' => 'Naveed Tools Updated',
            'address' => '14 Mall Road',
            'phone' => '03007654321',
        ])->assertRedirect();
        $this->assertSame('Naveed Tools Updated', $shop->fresh()->name);
        $this->assertSame('14 Mall Road', $shop->fresh()->address);
    }

    public function test_store_url_slug_is_unique_and_invalid_values_are_rejected(): void
    {
        $first = $this->registerSeller('seller_partner');
        $second = $this->registerSeller('store_partner');
        $this->saveStore($first, 'Solar House', 'solar-house');

        $this->actingAs($second)->post(route('seller.onboarding.store.update'), [
            'name' => 'Solar House',
            'address' => 'Industrial Area',
            'phone' => '0421112223',
        ])->assertRedirect();
        $this->assertSame('solar-house-2', $second->fresh()->shop->slug);

        $this->actingAs($second)->post(route('seller.onboarding.store.update'), [
            'name' => 'Solar House West',
            'address' => 'Industrial Area',
            'phone' => '0421112223',
            'slug' => 'solar-house',
        ])->assertSessionHasErrors('slug');
        $this->assertSame('solar-house-2', $second->fresh()->shop->slug);

        $this->actingAs($second)->post(route('seller.onboarding.store.update'), [
            'name' => '!!!',
            'address' => 'Industrial Area',
            'phone' => '0421112223',
            'slug' => '',
        ])->assertSessionHasErrors('name');

        $this->actingAs($second)->post(route('seller.onboarding.store.update'), [
            'name' => 'Solar House West',
            'address' => 'Industrial Area',
            'phone' => '0421112223',
            'slug' => 'Solar House',
        ])->assertSessionHasErrors('slug');
    }

    public function test_profile_completion_and_moderation_status_are_visible_without_audit_details(): void
    {
        $seller = $this->registerSeller('seller_partner');

        $this->actingAs($seller)->get(route('seller.onboarding.store'))
            ->assertOk()
            ->assertSee('Profile incomplete', false)
            ->assertSee('Store name', false);

        $this->saveStore($seller, 'Complete Store '.uniqid(), null);
        $shop = $seller->fresh()->shop;

        $this->actingAs($seller)->get(route('seller.onboarding.store'))
            ->assertOk()
            ->assertSee('Profile complete', false)
            ->assertSee('Pending', false)
            ->assertSee($shop->slug, false)
            ->assertDontSee('moderation_actions', false);

        app(CatalogModeration::class)->rejectSeller($shop, $this->admin(), 'Missing tax registration.');

        $this->actingAs($seller)->get(route('seller.onboarding.store'))
            ->assertOk()
            ->assertSee('Rejected', false)
            ->assertSee('Missing tax registration.', false)
            ->assertDontSee('moderation_actions', false);
    }

    public function test_seller_cannot_self_approve_or_change_moderation_or_commission(): void
    {
        $seller = $this->registerSeller('seller_partner');
        $shop = $this->saveStore($seller, 'Guarded Store '.uniqid(), null);
        $shop->commission_percentage = 4;
        $shop->commission_type = 'percentage';
        $shop->save();

        $this->actingAs($seller)->post(route('seller.onboarding.store.update'), [
            'name' => $shop->name,
            'address' => $shop->address,
            'phone' => $shop->phone,
            'verification_status' => 1,
        ])->assertForbidden();

        $this->actingAs($seller)->post(route('seller.shop.update'), [
            'shop_id' => $shop->id,
            'name' => $shop->name,
            'address' => $shop->address,
            'commission_percentage' => 90,
            'commission_type' => 'flat',
        ])->assertForbidden();

        $fresh = $shop->fresh();
        $this->assertSame(0, (int) $fresh->verification_status);
        $this->assertNull($fresh->profile_rejection_reason);
        $this->assertEquals(4, (float) $fresh->commission_percentage);
        $this->assertSame('percentage', $fresh->commission_type);

        $this->actingAs($seller)->get(route('seller.onboarding.store'))
            ->assertOk()
            ->assertSee('read-only', false)
            ->assertSee('4%', false);
        $this->actingAs($seller)->get(route('business_settings.vendor_commission'))->assertNotFound();
    }

    public function test_non_seller_cannot_access_onboarding_or_store_setup(): void
    {
        $customer = User::find(DB::table('users')->insertGetId([
            'name' => 'Onboarding Customer',
            'email' => 'onboarding_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->actingAs($customer)->get(route('seller.onboarding.register'))->assertNotFound();
        $this->actingAs($customer)->post(route('seller.onboarding.register.store'), [
            'name' => 'Blocked',
            'email' => 'blocked_'.uniqid().'@test.com',
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
            'seller_type' => 'seller_partner',
        ])->assertNotFound();
        $this->actingAs($customer)->get(route('seller.onboarding.store'))->assertNotFound();
        $this->actingAs($customer)->get(route('seller.shop.index'))->assertNotFound();
        $this->get(route('seller.onboarding.store'))->assertNotFound();
    }

    private function registerSeller(string $type): User
    {
        $email = 'seller_'.uniqid().'@test.com';
        $this->post(route('seller.onboarding.register.store'), [
            'name' => 'Seller '.uniqid(),
            'email' => $email,
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
            'seller_type' => $type,
        ])->assertRedirect();

        $user = User::where('email', $email)->first();
        auth()->logout();

        return $user;
    }

    private function saveStore(User $seller, string $name, ?string $slug): Shop
    {
        $payload = [
            'name' => $name,
            'address' => 'Test Address',
            'phone' => '03001112223',
        ];
        if ($slug !== null) {
            $payload['slug'] = $slug;
        }

        $response = $this->actingAs($seller)->post(route('seller.onboarding.store.update'), $payload);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        return $seller->fresh()->shop;
    }

    private function admin(): User
    {
        $admin = User::find(DB::table('users')->insertGetId([
            'name' => 'Onboarding Admin',
            'email' => 'onboarding_admin_'.uniqid().'@test.com',
            'user_type' => 'admin',
            'banned' => 0,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));
        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin->assignRole($role);

        return $admin;
    }
}
