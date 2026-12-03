<?php

namespace Tests\Isolated;

use App\Services\PaymentConfirmation;
use App\Services\PaymentGateway\GatewayResult;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;

class PaymentConfirmationCorrelationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['payments' => [
            'stripe' => ['currency' => 'PKR', 'minor_unit' => 100],
            'razorpay' => ['currency' => 'PKR'],
        ]]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_paid_gateway_result_requires_exact_configured_amount_and_currency(): void
    {
        $check = new \ReflectionMethod(PaymentConfirmation::class, 'matchesAmountAndCurrency');
        $intent = (object) ['amount' => '1250.00'];

        self::assertTrue($check->invoke(new PaymentConfirmation(new \App\Services\PaymentIntentRecorder()), 'stripe', $intent,
            new GatewayResult('paid', 'session', null, ['amount_minor' => 125000, 'currency' => 'pkr'])));
        self::assertFalse($check->invoke(new PaymentConfirmation(new \App\Services\PaymentIntentRecorder()), 'stripe', $intent,
            new GatewayResult('paid', 'session', null, ['amount_minor' => 124999, 'currency' => 'PKR'])));
        self::assertFalse($check->invoke(new PaymentConfirmation(new \App\Services\PaymentIntentRecorder()), 'stripe', $intent,
            new GatewayResult('paid', 'session', null, ['amount_minor' => 125000, 'currency' => 'USD'])));
        self::assertFalse($check->invoke(new PaymentConfirmation(new \App\Services\PaymentIntentRecorder()), 'stripe', $intent,
            new GatewayResult('paid', 'session', null, ['currency' => 'PKR'])));
    }

    public function test_gateway_result_must_identify_the_payment_intents_order(): void
    {
        $check = new \ReflectionMethod(PaymentConfirmation::class, 'matchesOrderIdentity');
        $confirmation = new PaymentConfirmation(new \App\Services\PaymentIntentRecorder());
        $intent = (object) ['order_id' => 44];

        self::assertTrue($check->invoke($confirmation, $intent, new GatewayResult('paid', 'session', null, ['order_id' => '44'])));
        self::assertFalse($check->invoke($confirmation, $intent, new GatewayResult('paid', 'session', null, ['order_id' => '45'])));
        self::assertFalse($check->invoke($confirmation, $intent, new GatewayResult('paid', 'session')));
    }
}
