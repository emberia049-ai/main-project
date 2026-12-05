<?php

namespace Tests\Feature;

use App\Providers\RouteServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\TestCase;

class ApiAuthRateLimitConfigurationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en', 'key' => 'unit-test-key']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->app->instance('events', new Dispatcher($this->app));
        $this->app->instance('cache.store', new CacheRepository(new ArrayStore()));
        $router = new Router($this->app['events'], $this->app);
        $this->app->instance('router', $router);
        $this->app->instance('routes', $router->getRoutes());
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public function test_sensitive_api_routes_use_endpoint_specific_rate_limits(): void
    {
        Route::middleware('api')->prefix('api')->group(base_path('routes/api.php'));
        $routes = collect(app('router')->getRoutes())->keyBy(fn ($route) => $route->uri());

        foreach ([
            'api/v2/auth/login' => 'throttle:api-auth',
            'api/v2/auth/signup' => 'throttle:api-auth',
            'api/v2/auth/password/forget_request' => 'throttle:api-recovery',
            'api/v2/auth/password/confirm_reset' => 'throttle:api-recovery',
            'api/v2/auth/password/resend_code' => 'throttle:api-recovery',
            'api/v2/auth/resend_code' => 'throttle:api-recovery',
            'api/v2/guest-user-account-create' => 'throttle:api-auth',
        ] as $uri => $expectedMiddleware) {
            $this->assertArrayHasKey($uri, $routes->all(), $uri.' must be registered');
            $this->assertContains($expectedMiddleware, $routes[$uri]->gatherMiddleware(), $uri.' must use '.$expectedMiddleware);
        }
    }

    public function test_auth_and_recovery_limits_are_low_and_keyed_by_identifier_and_ip(): void
    {
        $provider = new class($this->app) extends RouteServiceProvider {
            public function configureForTest(): void { $this->configureRateLimiting(); }
        };
        $provider->configureForTest();

        $authRequest = Request::create('/api/v2/auth/login', 'POST', ['email' => 'person@example.test']);
        $authRequest->server->set('REMOTE_ADDR', '192.0.2.10');
        $authLimit = RateLimiter::limiter('api-auth')($authRequest);
        $this->assertCount(2, $authLimit);
        $this->assertSame([60, 10], array_map(fn (Limit $limit) => $limit->maxAttempts, $authLimit));
        $this->assertStringContainsString('api-auth-ip:192.0.2.10', $authLimit[0]->key);
        $this->assertStringContainsString(hash('sha256', 'person@example.test|192.0.2.10'), $authLimit[1]->key);

        $recoveryRequest = Request::create('/api/v2/auth/password/forget_request', 'POST', ['email_or_phone' => 'person@example.test']);
        $recoveryRequest->server->set('REMOTE_ADDR', '192.0.2.10');
        $recoveryLimit = RateLimiter::limiter('api-recovery')($recoveryRequest);
        $this->assertCount(2, $recoveryLimit);
        $this->assertSame([15, 3], array_map(fn (Limit $limit) => $limit->maxAttempts, $recoveryLimit));
    }
}
