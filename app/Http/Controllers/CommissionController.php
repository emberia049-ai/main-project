<?php

namespace App\Http\Controllers;

use App\Models\CommissionHistory;
use App\Models\ProductSellerMap;
use App\Services\CommissionResolverService;
use Illuminate\Http\Request;
use App\Models\SellerWithdrawRequest;
use App\Models\Payment;
use App\Models\Shop;
use App\Models\User;
use Session;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use App\Notifications\PayoutNotification;
use App\Utility\EmailUtility;

class CommissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:pay_to_seller')->only('pay_to_seller');
    }

    //redirect to payment controllers according to selected payment gateway for seller payment
    public function pay_to_seller(Request $request)
    {
        $validated = $request->validate([
            'shop_id' => ['required', 'integer', 'exists:shops,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_option' => ['nullable', 'in:cash,bank_payment'],
            'payment_withdraw' => ['nullable', 'in:withdraw_request'],
            'withdraw_request_id' => ['required_if:payment_withdraw,withdraw_request', 'nullable', 'integer'],
            'txn_code' => ['nullable', 'string', 'max:255'],
        ]);

        $shop = Shop::query()->findOrFail($validated['shop_id']);
        $amount = bcadd((string) $validated['amount'], '0.00', 2);
        if (($validated['payment_withdraw'] ?? null) === 'withdraw_request') {
            abort_unless(in_array($validated['payment_option'] ?? null, ['cash', 'bank_payment'], true), 422, translate('Select a valid payout method.'));
            $withdrawal = SellerWithdrawRequest::query()
                ->whereKey($validated['withdraw_request_id'])
                ->where('user_id', $shop->user_id)
                ->where('status', '0')
                ->firstOrFail();
            abort_unless(bccomp(bcadd((string) $withdrawal->amount, '0.00', 2), $amount, 2) === 0, 409, translate('Payout amount must match the pending request.'));
            abort_unless(bccomp(bcadd((string) $shop->admin_to_pay, '0.00', 2), $amount, 2) >= 0, 409, translate('Seller payable balance is no longer sufficient.'));
        }
        if (($validated['payment_option'] ?? null) === 'cash') {
            abort_unless((int) $shop->cash_on_delivery_status === 1, 422, translate('Cash payout is not enabled for this seller.'));
        }
        if (($validated['payment_option'] ?? null) === 'bank_payment') {
            abort_unless((int) $shop->bank_payment_status === 1, 422, translate('Bank payout is not enabled for this seller.'));
        }

        $data['shop_id'] = (int) $validated['shop_id'];
        $data['amount'] = $amount;
        $data['payment_method'] = $validated['payment_option'] ?? null;
        $data['payment_withdraw'] = $validated['payment_withdraw'] ?? null;
        $data['withdraw_request_id'] = $validated['withdraw_request_id'] ?? null;

        $data['txn_code'] = $validated['txn_code'] ?? null;

        $request->session()->put('payment_type', 'seller_payment');
        $request->session()->put('payment_data', $data);

        if ($request->payment_option == 'cash') {
            return $this->seller_payment_done($request->session()->get('payment_data'), null);
        }
        elseif ($request->payment_option == 'bank_payment') {
            return $this->seller_payment_done($request->session()->get('payment_data'), null);
        }
        else {
            $payment_data = $request->session()->get('payment_data');
            abort_unless(empty($payment_data['payment_withdraw']), 422, translate('Select a supported payout method.'));
            [$shop] = DB::transaction(function () use ($payment_data) {
                $shop = Shop::query()->whereKey($payment_data['shop_id'])->lockForUpdate()->firstOrFail();
                $amount = bcadd((string) $payment_data['amount'], '0.00', 2);
                $currentDue = bcadd((string) ($shop->admin_to_pay ?? '0'), '0.00', 2);
                $dueToAdmin = bccomp($currentDue, '0.00', 2) < 0 ? bcsub('0.00', $currentDue, 2) : '0.00';
                abort_unless(bccomp($currentDue, '0.00', 2) <= 0 && bccomp($amount, $dueToAdmin, 2) <= 0, 409, translate('Amount exceeds the amount due to admin.'));
                $shop->admin_to_pay = bcadd($currentDue, $amount, 2);
                $shop->save();

                $payment = new Payment;
                $payment->seller_id = $shop->user->id;
                $payment->amount = $amount;
                $payment->payment_method = 'Seller paid to admin';
                $payment->txn_code = $payment_data['txn_code'];
                $payment->payment_details = null;
                $payment->save();

                return [$shop];
            });

            flash(translate('Payment completed'))->success();
            return redirect()->route('sellers.index');
        }
    }

    //redirects to this method after successfull seller payment
    public function seller_payment_done($payment_data, $payment_details){
        [$shop, $seller_withdraw_request] = DB::transaction(function () use ($payment_data, $payment_details) {
            $shop = Shop::query()->whereKey($payment_data['shop_id'])->lockForUpdate()->firstOrFail();
            $amount = bcadd((string) $payment_data['amount'], '0.00', 2);
            abort_unless(bccomp(bcadd((string) $shop->admin_to_pay, '0.00', 2), $amount, 2) >= 0, 409, translate('Seller payable balance is no longer sufficient.'));

            $withdrawal = null;
            if (($payment_data['payment_withdraw'] ?? null) === 'withdraw_request') {
                $withdrawal = SellerWithdrawRequest::query()
                    ->whereKey($payment_data['withdraw_request_id'])
                    ->where('user_id', $shop->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                abort_unless((string) $withdrawal->status === '0', 409, translate('This payout request has already been decided.'));
                abort_unless(bccomp(bcadd((string) $withdrawal->amount, '0.00', 2), $amount, 2) === 0, 409, translate('Payout amount must match the pending request.'));
                $withdrawal->status = '1';
                $withdrawal->viewed = '1';
                $withdrawal->save();
            }

            $shop->admin_to_pay = bcsub(bcadd((string) $shop->admin_to_pay, '0.00', 2), $amount, 2);
            $shop->save();

            $payment = new Payment;
            $payment->seller_id = $shop->user->id;
            $payment->amount = $amount;
            $payment->payment_method = $payment_data['payment_method'];
            $payment->txn_code = $payment_data['txn_code'];
            $payment->payment_details = $payment_details;
            $payment->save();

            return [$shop, $withdrawal];
        });

        // Seller Payout Notification to seller
        $users = User::findMany($shop->user->id);
        $data = array();
        $data['user'] = $shop->user;
        $data['amount'] = $payment_data['amount'];
        $data['status'] = 'paid';
        $data['notification_type_id'] = get_notification_type('seller_payout', 'type')->id;
        Notification::send($users, new PayoutNotification($data));

        // Seller payout request email to admin & seller
        $emailIdentifiers = ['seller_payout_email_to_admin','seller_payout_email_to_seller'];
        EmailUtility::seller_payout($emailIdentifiers, $shop->user, $payment_data['amount'], ucwords(str_replace('_', ' ',$payment_data['payment_method'])));

        Session::forget('payment_data');
        Session::forget('payment_type');

        if ($payment_data['payment_withdraw'] == 'withdraw_request') {
            flash(translate('Payment completed'))->success();
            return redirect()->route('withdraw_requests_all');
        }
        else {
            flash(translate('Payment completed'))->success();
            return redirect()->route('sellers.index');
        }
    }

    //calculate seller commission after payment
    public function calculateCommission($order){
        $seller = $order->shop;
        foreach ($order->orderDetails as $orderDetail) {
            $orderDetail->payment_status = 'paid';
            $orderDetail->save();

            if ($seller != null) {
                $seller = $seller->fresh();
                if ($orderDetail->admin_profit_amount !== null && $orderDetail->admin_profit_amount !== '') {
                    $admin_commission = round((float) $orderDetail->admin_profit_amount, 2);
                } else {
                    $map = null;
                    if (!empty($orderDetail->item_skin)) {
                        $map = ProductSellerMap::where('original_skin', $orderDetail->item_skin)->first();
                    }

                    $product = $orderDetail->product;
                    $qty = max(1, (int) $orderDetail->quantity);
                    $unitPrice = (float) $orderDetail->price;
                    $split = app(CommissionResolverService::class)->calculateOrderDetailSplit(
                        $product,
                        $map,
                        $unitPrice,
                        $qty
                    );
                    $admin_commission = round((float) $split['admin_profit_amount'], 2);
                }

                if ($admin_commission > 0) {

                    if (get_setting('product_manage_by_admin') == 1) {
                        $seller_earning = ($orderDetail->tax + $orderDetail->price) - $admin_commission;
                        $seller->admin_to_pay += $seller_earning;
                    } else {
                        $seller_earning = ($orderDetail->tax + $orderDetail->shipping_cost + $orderDetail->price) - $admin_commission;
                        $seller->admin_to_pay = ($order->payment_type == 'cash_on_delivery') ?
                                                ($seller->admin_to_pay - $admin_commission) :
                                                ($seller->admin_to_pay += $seller_earning);
                    }

                    $seller->save();

                    $commission_history = new CommissionHistory;
                    $commission_history->order_id = $order->id;
                    $commission_history->order_detail_id = $orderDetail->id;
                    $commission_history->seller_id = $orderDetail->seller_id;
                    $commission_history->admin_commission = $admin_commission;
                    $commission_history->seller_earning = $seller_earning;
                    $commission_history->save();
                }
            }
        }

        if($seller != null && $order->payment_type != 'cash_on_delivery'){
            $seller = $seller->fresh();
            $seller->admin_to_pay -= $order->coupon_discount;
            $seller->save();
        }
    }
}
