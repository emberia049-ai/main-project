<?php

return [
    'customer_checkout_cod_only' => filter_var(env('CUSTOMER_CHECKOUT_COD_ONLY', false), FILTER_VALIDATE_BOOLEAN),

    // Prefer an explicit stable user id in production. If absent, delivery
    // earnings fail closed unless exactly one admin user exists.
    'earning_admin_user_id' => env('EARNING_ADMIN_USER_ID'),

    // When true, legacy /checkout order placement is blocked in favour of /customer/checkout.
    'contain_legacy_checkout' => filter_var(env('CONTAIN_LEGACY_CHECKOUT', true), FILTER_VALIDATE_BOOLEAN),

    // Private KYC uploads: `seller_kyc` (local) or `s3` when credentials are configured.
    'kyc_disk' => env('KYC_FILESYSTEM_DISK', 'seller_kyc'),

    // Playwright signed-in flows: run `php artisan commerce:e2e-prepare` when true (local/testing only).
    'e2e_fixtures' => filter_var(env('COMMERCE_E2E_FIXTURES', false), FILTER_VALIDATE_BOOLEAN),

    // Signed-in Playwright worker slots (see docs/testing/E2E_FIXTURE_ISOLATION.md).
    'e2e_fixture_workers' => (int) env('COMMERCE_E2E_WORKERS', 2),

    // When true, sellers must have fully approved KYC before catalog import (default off).
    'import_requires_kyc_approved' => filter_var(env('COMMERCE_IMPORT_REQUIRES_KYC', false), FILTER_VALIDATE_BOOLEAN),

    // When true, a cart spanning multiple sellers is split into one child order per
    // seller under a single combined total. Default off (fail closed) until one
    // gateway charge is verified to cover and reconcile every seller order.
    'combined_payment_enabled' => filter_var(env('COMMERCE_COMBINED_PAYMENT', false), FILTER_VALIDATE_BOOLEAN),
];
