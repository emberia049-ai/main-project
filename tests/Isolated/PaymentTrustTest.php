<?php

namespace Tests\Isolated;

use App\Http\Controllers\OrderController;
use PHPUnit\Framework\TestCase;

class PaymentTrustTest extends TestCase
{
    public function testPaymentMethodLabelsCannotEstablishPaidState(): void
    {
        $method = new \ReflectionMethod(OrderController::class, 'store');
        $source = file($method->getFileName());
        $body = implode('', array_slice($source, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
        foreach (['cash_on_counter', 'debit_card', 'credit_card'] as $label) {
            self::assertStringNotContainsString("payment_method == '$label'", $body);
        }
        self::assertStringNotContainsString("payment_status = 'paid'", $body);
    }

    public function testRemoteActivationCannotCreateAnAdminSession(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/Payment/StripeController.php');
        self::assertStringNotContainsString('auth()->login', $source);
        self::assertStringNotContainsString('check_activation', $source);
    }
}
