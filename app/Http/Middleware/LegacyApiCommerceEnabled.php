<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class LegacyApiCommerceEnabled
{
    public function handle(Request $request, Closure $next)
    {
        if (config('commerce.api_legacy_enabled', true)) {
            return $next($request);
        }

        return response()->json([
            'result' => false,
            'message' => 'This commerce API endpoint is deprecated. Use the web MVP checkout and payment flows.',
            'migration' => [
                'checkout' => route('customer.checkout'),
                'orders' => route('customerorders.index'),
                'refunds' => route('customer.refunds.index'),
            ],
        ], 410);
    }
}