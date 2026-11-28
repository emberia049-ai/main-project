<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Online payment gateways
    |--------------------------------------------------------------------------
    |
    | Credentials come from the environment and are never hardcoded. The
    | gateway is fail-closed: when it is disabled or unconfigured every call
    | throws, and orders simply stay on cash on delivery or manual transfer.
    |
    */

    'stripe' => [
        'type' => 'gateway',
        'enabled' => filter_var(env('STRIPE_PAYMENT_ENABLED', false), FILTER_VALIDATE_BOOLEAN)
            && filled(env('STRIPE_KEY'))
            && filled(env('STRIPE_SECRET')),
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        // Stripe charges in the currency's minor unit; PKR is a two-decimal currency.
        'currency' => strtoupper((string) env('STRIPE_CURRENCY', 'PKR')),
        'minor_unit' => (int) env('STRIPE_MINOR_UNIT', 100),
    ],

    'razorpay' => [
        'type' => 'gateway',
        'enabled' => filter_var(env('RAZORPAY_PAYMENT_ENABLED', false), FILTER_VALIDATE_BOOLEAN)
            && filled(env('RAZOR_KEY'))
            && filled(env('RAZOR_SECRET')),
        'key' => env('RAZOR_KEY'),
        'secret' => env('RAZOR_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', ''),
        'currency' => strtoupper((string) env('RAZORPAY_CURRENCY', 'PKR')),
    ],

];