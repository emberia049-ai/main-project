<?php

namespace Tests\Isolated;

use App\Http\Controllers\DemoController;
use App\Http\Controllers\Payment\StripeController;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PrivilegedEntryPointTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public function testRemoteActivationCallbackAndImplicitAdminLoginSurfaceAreRemoved(): void
    {
        self::assertFalse(method_exists(StripeController::class, 'checkout_payment_detail'));
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/Payment/StripeController.php');
        self::assertStringNotContainsString('activation.activeitzone.com', $source);
        self::assertStringNotContainsString('auth()->login', $source);
    }

    public function testLegacyMaintenanceControllerFailsClosedEvenForAStaleRoute(): void
    {
        try {
            new DemoController();
            self::fail('Legacy maintenance controller remained callable.');
        } catch (NotFoundHttpException $e) {
            self::assertSame(404, $e->getStatusCode());
        }
    }

    public function testPublicRouteInventoryContainsNoLegacyMutationOrActivationPaths(): void
    {
        $routes = file_get_contents(dirname(__DIR__, 2).'/routes/web.php');
        foreach (['/checkout-payment-detail', '/demo/cron_1', '/demo/cron_2', '/convert_assets', '/convert_category',
            '/convert_tax', '/set-category', '/insert_product_variant_forcefully', '/update_seller_id_in_orders/',
            '/migrate_attribute_values'] as $path) {
            self::assertStringNotContainsString($path, $routes);
        }
    }
}
