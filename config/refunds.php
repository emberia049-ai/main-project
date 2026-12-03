<?php

return [
    'policy_reference' => 'refund-policy-pk-v1-2026-10-26',
    'safepay' => [
        // Intentionally off. Enable only after merchant onboarding, endpoint confirmation, and sandbox certification.
        'enabled' => (bool) env('REFUND_SAFEPAY_ENABLED', false),
        'production_approved' => (bool) env('REFUND_SAFEPAY_PRODUCTION_APPROVED', false),
        'base_url' => env('REFUND_SAFEPAY_BASE_URL', 'https://sandbox.api.getsafepay.com'),
        'secret' => env('REFUND_SAFEPAY_SECRET'),
        'merchant_account_reference' => env('REFUND_SAFEPAY_ACCOUNT_REFERENCE'),
        'submit_path' => env('REFUND_SAFEPAY_SUBMIT_PATH'),
        'reconcile_path' => env('REFUND_SAFEPAY_RECONCILE_PATH'),
        'operation_reference_path' => env('REFUND_SAFEPAY_OPERATION_REFERENCE_PATH', 'data.action.request_id'),
        'state_path' => env('REFUND_SAFEPAY_STATE_PATH', 'data.refund.state'),
        'timeout' => 10,
        'webhook' => [
            // Raast v1 is a separate contract from older card webhooks. Keep disabled until the merchant contract confirms it.
            'enabled' => (bool) env('REFUND_SAFEPAY_WEBHOOK_ENABLED', false),
            'contract' => env('REFUND_SAFEPAY_WEBHOOK_CONTRACT'),
            'aggregator_id' => env('REFUND_SAFEPAY_AGGREGATOR_ID'),
            'secret' => env('REFUND_SAFEPAY_WEBHOOK_SECRET'),
            'previous_secret' => env('REFUND_SAFEPAY_PREVIOUS_WEBHOOK_SECRET'),
            'tolerance_seconds' => 300,
            'max_body_bytes' => 1048576,
            // Subject paths are intentionally unset until certified merchant payload samples are approved.
            'payment_reference_path' => env('REFUND_SAFEPAY_PAYMENT_REFERENCE_PATH'),
            'payment_amount_path' => env('REFUND_SAFEPAY_PAYMENT_AMOUNT_PATH'),
            'payment_currency_path' => env('REFUND_SAFEPAY_PAYMENT_CURRENCY_PATH'),
            'refund_operation_path' => env('REFUND_SAFEPAY_REFUND_OPERATION_PATH'),
        ],
    ],
    'delivery' => [
        // Populate only with server-side carrier/admin transition identifiers approved during activation.
        'trusted_sources' => array_values(array_filter(array_map('trim', explode(',', (string) env('REFUND_TRUSTED_DELIVERY_SOURCES', ''))))),
    ],
];
