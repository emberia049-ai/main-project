<?php

namespace Tests\Isolated;

use App\Http\Controllers\Api\V2\OnlinePaymentController;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class LegacyOnlinePaymentSuccessTest extends TestCase
{
    public function test_redirect_parameters_cannot_confirm_or_credit_a_payment(): void
    {
        $request = Request::create('/api/v2/online-pay/success', 'GET', [
            'payment_type' => 'wallet_payment',
            'user_id' => 999,
            'amount' => '999999.99',
            'payment_details' => '{"status":"paid"}',
        ]);

        $response = (new OnlinePaymentController())->paymentSuccess($request);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(false, $response->getData(true)['result']);
    }
}
