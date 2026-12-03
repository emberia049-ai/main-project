<?php

namespace Tests\Isolated;

use App\Http\Controllers\CustomerCheckoutController;
use App\Models\User;
use App\Services\CustomerCheckout;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class CustomerCheckoutPaymentPolicyTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['payments' => [
            'stripe' => ['type' => 'gateway', 'enabled' => true],
            'razorpay' => ['type' => 'gateway', 'enabled' => false],
        ]]));
        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        $db = new Capsule($this->app);
        $db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $db->bootEloquent();
        $this->app->instance('db', $db->getDatabaseManager());
        \Illuminate\Database\Eloquent\Model::setConnectionResolver($db->getDatabaseManager());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
    }

    public function test_only_enabled_gateway_methods_are_published(): void
    {
        $controller = new CustomerCheckoutController();
        self::assertSame(['stripe'], $controller->getAllowedPaymentMethods());
        self::assertSame(['stripe'], array_column($controller->getPaymentMethods(), 'value'));
    }

    public function test_service_rejects_coding_or_manual_fallback_before_creating_an_order(): void
    {
        $checkout = new CustomerCheckout();
        $customer = new User();

        foreach (['cash_on_delivery', 'manual', null] as $method) {
            try {
                $checkout->place($customer, ['payment_method' => $method]);
                self::fail('A non-approved or missing payment method must be rejected.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('payment_method', $exception->errors());
            }
        }
    }
}
