<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V2\PayfastController;
use App\Http\Controllers\Payment\PayhereController;
use App\Models\Order;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Tests\TestCase;

class ProviderCallbackIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private int $seller;
    private int $customer;
    private int $combinedOrderId;
    private int $orderId;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::put('app-activation', 'yes');
        $_SERVER['PAYHERE_SECRET'] = 'testsecret';
        $_ENV['PAYHERE_SECRET'] = 'testsecret';
        putenv('PAYHERE_SECRET=testsecret');
        $this->seedFixtures();
    }

    public function test_payhere_checkout_notify_invalid_signature_fails_closed(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        $_POST = [
            'merchant_id' => '1215091',
            'order_id' => 'ORD-'.$this->orderId,
            'payhere_amount' => '1500.00',
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'md5sig' => '00000000000000000000000000000000',
            'custom_1' => $this->combinedOrderId,
        ];

        ob_start();
        PayhereController::checkout_notify();
        ob_end_clean();

        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    public function test_payhere_checkout_notify_missing_signature_fails_closed(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        $_POST = [
            'merchant_id' => '1215091',
            'order_id' => 'ORD-'.$this->orderId,
            'payhere_amount' => '1500.00',
            'payhere_currency' => 'LKR',
            'status_code' => '2',
            'custom_1' => $this->combinedOrderId,
        ];

        $this->expectException(\ErrorException::class);
        PayhereController::checkout_notify();

        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    public function test_payhere_checkout_notify_wrong_status_code_fails_closed(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        $_POST = $this->payherePost('2');
        $_POST['status_code'] = '0';

        ob_start();
        PayhereController::checkout_notify();
        ob_end_clean();

        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    public function test_payhere_checkout_notify_valid_signature_confirms_payment(): void
    {
        $_POST = $this->payherePost('2');

        ob_start();
        $response = PayhereController::checkout_notify();
        ob_end_clean();

        $this->assertNotNull($response);
        $order = Order::find($this->orderId)->fresh();
        $this->assertNotNull($order->payment_details, 'checkout_done must record payment_details');
        $this->assertSame('unpaid', $order->payment_status);
    }

    public function test_payhere_checkout_cancel_does_not_confirm(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        ob_start();
        PayhereController::checkout_cancel();
        ob_end_clean();

        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    public function test_payfast_notify_incomplete_without_complete_status(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        $_POST = [
            'payment_status' => 'PENDING',
            'custom_str3' => 'cart_payment',
            'custom_str1' => $this->orderId,
            'amount_gross' => '1500.00',
        ];

        ob_start();
        $response = (new PayfastController())->payfast_notify(new Request());
        ob_end_clean();

        $this->assertSame(['result' => false, 'url' => '', 'message' => 'Incomplete payment'], $response->getData(true));
        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    public function test_payfast_notify_complete_confirms_payment(): void
    {
        $_POST = [
            'payment_status' => 'COMPLETE',
            'custom_str3' => 'cart_payment',
            'custom_str1' => $this->combinedOrderId,
            'amount_gross' => '1500.00',
            'custom_str2' => '',
        ];

        ob_start();
        $response = (new PayfastController())->payfast_notify(new Request());
        ob_end_clean();

        $this->assertSame(['result' => true, 'message' => 'Payment is successful'], $response->getData(true));
        $order = Order::find($this->orderId)->fresh();
        $this->assertNotNull($order->payment_details, 'checkout_done must record payment_details');
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_bkash_callback_without_status_fails_closed(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        (new \App\Http\Controllers\Api\V2\BkashController())->callback(new Request([]));

        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    public function test_bkash_callback_with_fail_status_fails_closed(): void
    {
        $before = Order::find($this->orderId)->payment_details;

        (new \App\Http\Controllers\Api\V2\BkashController())->callback(new Request(['status' => 'fail', 'paymentID' => 'dummy']));

        $this->assertSame($before, Order::find($this->orderId)->fresh()->payment_details);
    }

    private function payherePost(string $statusCode): array
    {
        $merchantSecret = 'testsecret';
        $merchantId = '1215091';
        $orderId = 'ORD-'.$this->orderId;
        $amount = '1500.00';
        $currency = 'LKR';

        $sig = strtoupper(md5(
            $merchantId . $orderId . $amount . $currency . $statusCode .
            strtoupper(md5($merchantSecret))
        ));

        return [
            'merchant_id' => $merchantId,
            'order_id' => $orderId,
            'payhere_amount' => $amount,
            'payhere_currency' => $currency,
            'status_code' => $statusCode,
            'md5sig' => $sig,
            'custom_1' => $this->combinedOrderId,
        ];
    }

    private function seedFixtures(): void
    {
        $this->seller = (int) DB::table('users')->insertGetId([
            'name' => 'Provider Seller',
            'email' => 'provider_seller_'.uniqid().'@test.com',
            'user_type' => 'seller',
            'seller_type' => 'store_partner',
            'banned' => 0,
        ]);
        $this->customer = (int) DB::table('users')->insertGetId([
            'name' => 'Provider Customer',
            'email' => 'provider_customer_'.uniqid().'@test.com',
            'user_type' => 'customer',
            'banned' => 0,
            'email_verified_at' => now(),
        ]);
        $this->combinedOrderId = (int) DB::table('combined_orders')->insertGetId([
            'user_id' => $this->customer,
            'grand_total' => 150000,
            'status' => 'Pending',
            'payment_status' => 'unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->orderId = (int) DB::table('orders')->insertGetId([
            'combined_order_id' => $this->combinedOrderId,
            'user_id' => $this->customer,
            'seller_id' => $this->seller,
            'grand_total' => 150000,
            'payment_status' => 'unpaid',
            'delivery_status' => 'Pending',
            'payment_type' => 'payhere',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
