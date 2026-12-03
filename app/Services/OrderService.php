<?php
namespace App\Services;

use Illuminate\Http\Request;

use App\Models\Order;
use App\Models\ProductStock;
use App\Models\SmsTemplate;
use App\Models\User;
use App\Enums\DeliveryStatus;
use App\Services\DeliveryEarning;
use App\Utility\NotificationUtility;
use App\Utility\SmsUtility;


class OrderService{

    public function handle_delivery_status(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor && $actor->user_type === 'seller' && !(bool) $actor->banned, 403);
        $orderId = filter_var($request->input('order_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $requestedStatus = $request->input('status');
        abort_unless($orderId && in_array($requestedStatus, ['confirmed', 'delivered', 'cancelled'], true), 422, 'Invalid delivery update.');
        $order = Order::query()->whereHas('orderDetails', fn ($query) => $query->where('seller_id', $actor->id))
            ->findOrFail($orderId);
        $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
        $sellerMayDeliverConfirmed = $current === DeliveryStatus::Confirmed && $requestedStatus === 'delivered';
        abort_unless($current && ($current->canTransitionTo((string) $requestedStatus) || $sellerMayDeliverConfirmed), 422, 'This delivery status change is not allowed.');

        if ($requestedStatus === 'delivered') {
            $order = app(DeliveryEarning::class)->deliver((int) $order->id, $actor);
        } elseif ($requestedStatus === 'cancelled') {
            abort_unless(
                app(OrderCancellationService::class)->cancelSellerLines((int) $order->id, (int) $actor->id),
                422,
                'This seller order line is already cancelled.'
            );
            $order = $order->fresh();
        } else {
            $details = $order->orderDetails()->where('seller_id', $actor->id)->get();
            foreach ($details as $detail) {
                $detail->delivery_status = $requestedStatus;
                $detail->save();
            }
            if (!$order->orderDetails()->where('delivery_status', '!=', $requestedStatus)->exists()) {
                $order->delivery_viewed = '0';
                $order->delivery_status = $request->status;
                $order->save();
            }
        }

        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'delivery_status_change')->first()->status == 1) {
            try {
                SmsUtility::delivery_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {

            }
        }

        //sends Notifications to user
        NotificationUtility::sendNotification($order, $requestedStatus);
        if (get_setting('google_firebase') == 1 && $order->user->device_token != null) {
            $request->device_token = $order->user->device_token;
            $request->title = "Order updated !";
            $status = str_replace("_", "", $order->delivery_status);
            $request->text = " Your order {$order->code} has been {$status}";

            $request->type = "order";
            $request->id = $order->id;
            $request->user_id = $order->user->id;

            NotificationUtility::sendFirebaseNotification($request);
        }


        if (addon_is_activated('delivery_boy')) {
            if (auth()->user()->user_type == 'delivery_boy') {
                $deliveryBoyController = new DeliveryBoyController;
                $deliveryBoyController->store_delivery_history($order);
            }
        }
    }

    public function handle_payment_status(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor && $actor->user_type === 'seller' && !(bool) $actor->banned, 403);
        $orderId = filter_var($request->input('order_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_unless($orderId && $request->input('status') === 'paid', 422, 'Invalid payment update.');
        $order = Order::query()->whereHas('orderDetails', fn ($query) => $query->where('seller_id', $actor->id))
            ->findOrFail($orderId);
        abort_unless($order->payment_type === 'cash_on_delivery', 403, 'Only collected cash-on-delivery payments can be confirmed manually.');
        $confirmation = app(ManualCodPaymentConfirmation::class)->confirm((int) $order->id, $actor);
        $order = $confirmation['order']->fresh(['user']);
        if (!$confirmation['changed']) {
            return 1;
        }


        if ($order->payment_status == 'paid' && $order->commission_calculated == 0) {
            calculateCommissionAffilationClubPoint($order);
        }

        //sends Notifications to user
        NotificationUtility::sendNotification($order, $request->status);
        if (get_setting('google_firebase') == 1 && $order->user->device_token != null) {
            $request->device_token = $order->user->device_token;
            $request->title = "Order updated !";
            $status = str_replace("_", "", $order->payment_status);
            $request->text = " Your order {$order->code} has been {$status}";

            $request->type = "order";
            $request->id = $order->id;
            $request->user_id = $order->user->id;

            NotificationUtility::sendFirebaseNotification($request);
        }


        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'payment_status_change')->first()->status == 1) {
            try {
                SmsUtility::payment_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {

            }
        }
        return 1;
    
    }

}
