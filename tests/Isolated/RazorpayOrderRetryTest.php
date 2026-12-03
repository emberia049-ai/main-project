<?php

namespace Tests\Isolated;

use App\Services\PaymentGateway\RazorpayGateway;
use PHPUnit\Framework\TestCase;

class RazorpayOrderRetryTest extends TestCase
{
    public function test_receipt_is_stable_bounded_and_bound_to_payment_intent_id(): void
    {
        $gateway = new RazorpayGateway();
        $receipt = new \ReflectionMethod($gateway, 'receiptForIntent');
        $first = $receipt->invoke($gateway, (object) ['id' => 712]);
        $retry = $receipt->invoke($gateway, (object) ['id' => 712]);
        $other = $receipt->invoke($gateway, (object) ['id' => 713]);

        self::assertSame($first, $retry);
        self::assertLessThanOrEqual(40, strlen($first));
        self::assertNotSame($first, $other);
    }

    public function test_existing_provider_order_must_match_local_intent_and_charge(): void
    {
        $gateway = new RazorpayGateway();
        $matches = new \ReflectionMethod($gateway, 'matchesOrder');
        $providerOrder = (object) [
            'receipt' => 'bgh-receipt',
            'amount' => 125000,
            'currency' => 'PKR',
            'notes' => ['order_id' => '44', 'payment_intent_id' => '712'],
        ];
        $meta = ['order_id' => '44', 'payment_intent_id' => '712'];

        self::assertTrue($matches->invoke($gateway, $providerOrder, 'bgh-receipt', $meta, 125000, 'PKR'));
        self::assertFalse($matches->invoke($gateway, $providerOrder, 'bgh-other', $meta, 125000, 'PKR'));
        self::assertFalse($matches->invoke($gateway, $providerOrder, 'bgh-receipt', $meta, 124999, 'PKR'));
    }

    public function test_nested_razorpay_webhook_entity_populates_confirmation_evidence(): void
    {
        $gateway = new RazorpayGateway();
        $parse = new \ReflectionMethod($gateway, 'fromWebhookPayload');
        $result = $parse->invoke($gateway, [
            'id' => 'evt_1',
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => [
                'id' => 'pay_1',
                'order_id' => 'order_1',
                'status' => 'captured',
                'amount' => 125000,
                'currency' => 'PKR',
                'notes' => ['order_id' => '44', 'payment_intent_id' => '712'],
            ]]],
        ]);

        self::assertSame('paid', $result->status);
        self::assertSame('order_1', $result->reference);
        self::assertSame('44', $result->meta['order_id']);
        self::assertSame(125000, $result->meta['amount_minor']);
        self::assertSame('PKR', $result->meta['currency']);
        self::assertSame('evt_1', $result->meta['webhook_id']);
    }
}
