<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerPackageController;
use App\Http\Controllers\Controller;
use App\Models\CombinedOrder;
use App\Models\CustomerPackage;
use App\Models\Order;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Session;
use Auth;

class WalletController extends Controller
{
    public function pay(){
        if(Session::has('payment_type')){
            $paymentType = Session::get('payment_type');
            $paymentData = Session::get('payment_data');
            $user = Auth::user();

            if (in_array($paymentType, ['cart_payment', 'order_re_payment'], true)) {
                return redirect()->route('customer.checkout')->withErrors([
                    'checkout' => 'Wallet payment must be completed through the current customer checkout flow.',
                ]);
            }

            if ($paymentType == 'customer_package_payment') {
                $customer_package = CustomerPackage::findOrFail($paymentData['customer_package_id']);
                $amount = $customer_package->amount;
                if ((int) $user->customer_package_id === (int) $customer_package->id) {
                    return redirect()->route('dashboard');
                }
                $wallet = Wallet::accountFor((int) $user->getAuthIdentifier(), true, true);
                $attemptId = (string) ($paymentData['payment_attempt_id'] ?? '');
                abort_unless(preg_match('/^[0-9a-f-]{36}$/i', $attemptId) === 1, 422, 'Wallet package payment attempt is missing.');
                $result = DB::transaction(function () use ($wallet, $user, $amount, $attemptId, $paymentData) {
                    abort_unless($wallet && Wallet::debit([
                        'wallet_id' => $wallet->id,
                        'amount' => $amount,
                        'source' => 'legacy_wallet_payment:package:'.$attemptId,
                        'sourceUserId' => (int) $user->getAuthIdentifier(),
                        'description' => 'Wallet payment for customer package #'.$paymentData['customer_package_id'],
                    ]), 409, 'Insufficient wallet balance or wallet ledger unavailable.');
                    return (new CustomerPackageController)->purchase_payment_done($paymentData);
                }, 3);
                return $result;
            }
        }
    }
}
