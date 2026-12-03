<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class BlockUnapprovedPaymentRoutes
{
    private const API_LEGACY_CONTROLLERS = [
        'AamarpayController', 'BkashController', 'FlutterwaveController', 'InstamojoController',
        'IyzicoController', 'KhaltiController', 'MyfatoorahController', 'NagadController',
        'OnlinePaymentController', 'OfflinePaymentController', 'PayfastController', 'PaymobController',
        'PaystackController', 'PaytmController', 'PaypalController', 'PhonepeController',
        'RazorpayController', 'SslcommerzController', 'StripeController', 'TapController',
    ];

    public function handle(Request $request, Closure $next)
    {
        $action = (string) ($request->route()?->getActionName() ?? '');
        $legacyWebGateway = str_starts_with($action, 'App\\Http\\Controllers\\Payment\\')
            && !str_contains($action, '\\WalletController@');
        $legacyExternalGateway = in_array(strtok($action, '@'), [
            'App\\Http\\Controllers\\MyFatoorahController',
            'SebaCarrasco93\\LaravelPayku\\Http\\Controllers\\PaykuController',
        ], true);
        $legacyApiGateway = str_starts_with($action, 'App\\Http\\Controllers\\Api\\V2\\')
            && in_array(strtolower(class_basename(strtok($action, '@'))), array_map('strtolower', self::API_LEGACY_CONTROLLERS), true);
        $disabledManualFlow = in_array($action, [
            'App\\Http\\Controllers\\Api\\V2\\CustomerPackageController@purchase_package_offline',
            'App\\Http\\Controllers\\Api\\V2\\Seller\\SellerPackageController@purchase_package_offline',
            'App\\Http\\Controllers\\CustomerPackageController@purchase_package_offline',
            'App\\Http\\Controllers\\CheckoutController@uploadReceipts',
        ], true);

        if ($legacyWebGateway || $legacyApiGateway || $legacyExternalGateway || $disabledManualFlow) {
            $message = 'Payment collection is unavailable until an approved payment method is configured.';
            if ($request->expectsJson() || str_starts_with($request->path(), 'api/')) {
                return new JsonResponse(['result' => false, 'message' => $message], 503);
            }

            abort(503, $message);
        }

        return $next($request);
    }
}
