<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * HTTP-level smoke harness (browser E2E substitute until Playwright is wired in CI).
 */
class CommerceSmokeTest extends TestCase
{
    public function test_smoke_storefront_and_auth_entry_points(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('user.login'))->assertOk();
        $this->get(route('customer.checkout'))->assertRedirect(route('user.login'));
    }

    public function test_smoke_seller_and_admin_guards_without_session(): void
    {
        $this->get(route('seller.kyc.index'))->assertNotFound();
        $this->get(route('admin.operations.dashboard'))->assertRedirect();
        $this->get(route('admin.deposit_requests'))->assertRedirect();
    }
}