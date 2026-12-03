<?php

namespace Tests\Isolated;

use App\Http\Middleware\BlockUnapprovedPaymentRoutes;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\RoutingServiceProvider;
use PHPUnit\Framework\TestCase;

class BlockUnapprovedPaymentRoutesTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->register(RoutingServiceProvider::class);
    }

    public function test_legacy_api_gateway_and_manual_submission_are_fail_closed(): void
    {
        foreach ([
            'App\\Http\\Controllers\\Api\\V2\\StripeController@payment_success',
            'App\\Http\\Controllers\\Api\\V2\\OfflinePaymentController@submit',
            'App\\Http\\Controllers\\Api\\V2\\SslCommerzController@payment_success',
            'App\\Http\\Controllers\\Api\\V2\\PayfastController@pay',
            'App\\Http\\Controllers\\Api\\V2\\PayfastController@payfast_notify',
            'App\\Http\\Controllers\\Api\\V2\\PayfastController@payfast_return',
            'App\\Http\\Controllers\\Api\\V2\\PayfastController@payfast_cancel',
            'App\\Http\\Controllers\\CheckoutController@uploadReceipts',
            'App\\Http\\Controllers\\MyFatoorahController@webhook',
            'SebaCarrasco93\\LaravelPayku\\Http\\Controllers\\PaykuController@notify',
        ] as $action) {
            $request = $this->requestFor('/api/v2/legacy', $action);
            $response = (new BlockUnapprovedPaymentRoutes())->handle($request, fn () => null);

            self::assertSame(503, $response->getStatusCode(), $action);
        }
    }

    public function test_secure_gateway_webhook_and_unrelated_routes_continue(): void
    {
        foreach ([
            'App\\Http\\Controllers\\CustomerGatewayPaymentController@start',
            'App\\Http\\Controllers\\PaymentGatewayWebhookController@__invoke',
            'App\\Http\\Controllers\\Api\\V2\\OrderController@index',
        ] as $action) {
            $request = $this->requestFor('/api/v2/ordinary', $action);
            $called = false;
            $result = (new BlockUnapprovedPaymentRoutes())->handle($request, function () use (&$called) {
                $called = true;
                return 'passed';
            });

            self::assertTrue($called, $action);
            self::assertSame('passed', $result, $action);
        }
    }

    public function test_legacy_web_gateway_is_blocked_but_wallet_controller_is_not(): void
    {
        $middleware = new BlockUnapprovedPaymentRoutes();
        try {
            $middleware->handle($this->requestFor('/payment/stripe', 'App\\Http\\Controllers\\Payment\\StripeController@checkout'), fn () => null);
            self::fail('Legacy web gateway should be blocked.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            self::assertSame(503, $exception->getStatusCode());
        }

        $called = false;
        $passed = $middleware->handle($this->requestFor('/wallet', 'App\\Http\\Controllers\\Payment\\WalletController@recharge'), function () use (&$called) {
            $called = true;
            return 'passed';
        });
        self::assertTrue($called);
        self::assertSame('passed', $passed);
    }

    private function requestFor(string $uri, string $action): Request
    {
        $route = new class($action) {
            public function __construct(private string $action) {}
            public function getActionName(): string { return $this->action; }
        };
        $request = Request::create($uri, 'GET');
        $request->setRouteResolver(fn () => $route);
        return $request;
    }
}

