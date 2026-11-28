<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks legacy CheckoutController order placement so storefront orders
 * always go through CustomerCheckout + payment intents.
 */
class LegacyCheckoutContainment
{
    public static function active(): bool
    {
        return (bool) config('commerce.contain_legacy_checkout', true);
    }

    public static function block(Request $request): ?Response
    {
        if (!self::active()) {
            return null;
        }

        $message = 'Store checkout has moved to the customer checkout page.';

        if ($request->expectsJson()) {
            abort(410, $message);
        }

        return redirect()
            ->route('customer.checkout')
            ->withErrors(['checkout' => $message]);
    }
}