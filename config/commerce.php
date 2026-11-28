<?php

return [
    // Prefer an explicit stable user id in production. If absent, delivery
    // earnings fail closed unless exactly one admin user exists.
    'earning_admin_user_id' => env('EARNING_ADMIN_USER_ID'),

    // When true, legacy /checkout order placement is blocked in favour of /customer/checkout.
    'contain_legacy_checkout' => filter_var(env('CONTAIN_LEGACY_CHECKOUT', true), FILTER_VALIDATE_BOOLEAN),

    // When false, guarded API v2 commerce writers return HTTP 410 (Phase B deprecation).
    'api_legacy_enabled' => filter_var(env('COMMERCE_API_LEGACY_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
];
