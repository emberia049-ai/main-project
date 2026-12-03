<?php

namespace App\Http\Controllers\Api\V2;

use App\Enums\DeliveryStatus;
use App\Http\Resources\V2\PurchaseHistoryMiniCollection;
use App\Http\Resources\V2\DeliveryBoyPurchaseHistoryMiniCollection;
use Illuminate\Http\Request;
use App\Http\Resources\V2\DeliveryHistoryCollection;
use App\Http\Resources\V2\PurchaseHistoryCollection;
use App\Http\Resources\V2\PurchaseHistoryItemsCollection;
use App\Models\DeliveryBoy;
use App\Models\DeliveryHistory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Models\SmsTemplate;
use App\Utility\SmsUtility;
use App\Services\CourierCodCollection;
use Illuminate\Support\Facades\DB;


class DeliveryBoyController extends Controller
{

    /**
     * Show the list of assigned delivery by the admin.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */

    public function dashboard_summary($id)
    {
        $this->assertCourierActor($id);
        $order_query = Order::query();
        $order_query->where('assign_delivery_boy', $id);


        $delivery_boy = DeliveryBoy::where('user_id', $id)->first();

        return response()->json([
            'completed_delivery' => Order::where('assign_delivery_boy', $id)->where('delivery_status', 'delivered')->count(),
            'pending_delivery' => Order::where('assign_delivery_boy', $id)->where('delivery_status', '!=', 'delivered')->where('delivery_status', '!=', 'cancelled')->where('cancel_request', '0')->count(),
            'total_collection' => format_price($delivery_boy->total_collection),
            'total_earning' => format_price($delivery_boy->total_earning),
            'cancelled' => Order::where('assign_delivery_boy', $id)->where('delivery_status', 'cancelled')->count(),
            'on_the_way' => Order::where('assign_delivery_boy', $id)->where('delivery_status', 'on_the_way')->where('cancel_request', '0')->count(),
            'picked' => Order::where('assign_delivery_boy', $id)->where('delivery_status', 'picked_up')->where('cancel_request', '0')->count(),
            'assigned' => Order::where('assign_delivery_boy', $id)->where('delivery_status', 'pending')->where('cancel_request', '0')->count(),

        ]);
    }

    public function assigned_delivery($id)
    {
        $this->assertCourierActor($id);

        $order_query = Order::query();
        $order_query->where('assign_delivery_boy', $id);
        $order_query->where(function ($query) {
            $query->where(function ($q) {
                $q->where('delivery_status', 'pending')
                    ->where('cancel_request', '0');
            })->orWhere(function ($q) {
                $q->where('delivery_status', 'confirmed')
                    ->where('cancel_request', '0');
            });
        });

        return new DeliveryBoyPurchaseHistoryMiniCollection($order_query->latest('delivery_history_date')->paginate(10));
    }

    /**
     * Show the list of pickup delivery by the delivery boy.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function picked_up_delivery($id)
    {
        $this->assertCourierActor($id);
        $order_query = Order::query();
        $order_query->where('delivery_status', 'picked_up');
        $order_query->where('cancel_request', '0');

        return new DeliveryBoyPurchaseHistoryMiniCollection($order_query->where('assign_delivery_boy', $id)->latest('delivery_history_date')->paginate(10));
    }

    /**
     * Show the list of pickup delivery by the delivery boy.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function on_the_way_delivery($id)
    {
        $this->assertCourierActor($id);
        $order_query = Order::query();
        $order_query->where('delivery_status', 'on_the_way');
        $order_query->where('cancel_request', '0');

        return new DeliveryBoyPurchaseHistoryMiniCollection($order_query->where('assign_delivery_boy', $id)->latest('delivery_history_date')->paginate(10));
    }

    /**
     * Show the list of completed delivery by the delivery boy.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function completed_delivery($id)
    {
        $this->assertCourierActor($id);
        $order_query = Order::query();
        $order_query->where('delivery_status', 'delivered');

        if (request()->has('date_range') && request()->date_range != null &&  request()->date_range != "") {
            $max_date = date('Y-m-d H:i:s');
            $min_date = date('Y-m-d 00:00:00');
            if (request()->date_range == "today") {
                $min_date = date('Y-m-d 00:00:00');
            } else if (request()->date_range == "this_week") {
                $min_date = date('Y-m-d 00:00:00', strtotime("-7 days"));
            } else if (request()->date_range == "this_month") {
                $min_date = date('Y-m-d 00:00:00', strtotime("-30 days"));
            }

            $order_query->where('delivery_history_date','>=',$min_date)->where('delivery_history_date','<=',$max_date);

        }

        if (request()->has('payment_type') && request()->payment_type != null &&  request()->payment_type != "") {

            if (request()->payment_type == "cod") {
                $order_query->where('payment_type','=','cash_on_delivery');
            } else if (request()->payment_type == "non-cod") {
                $order_query->where('payment_type','!=','cash_on_delivery');
            }

        }

        return new DeliveryBoyPurchaseHistoryMiniCollection($order_query->where('assign_delivery_boy', $id)->latest('delivery_history_date')->paginate(10));
    }

    /**
     * Show the list of pending delivery by the delivery boy.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function pending_delivery($id)
    {
        $this->assertCourierActor($id);
        $order_query = Order::query();
        $order_query->where('delivery_status', '!=', 'delivered');
        $order_query->where('delivery_status', '!=', 'cancelled');
        $order_query->where('cancel_request', '0');

        return new DeliveryBoyPurchaseHistoryMiniCollection($order_query->where('assign_delivery_boy', $id)->latest('delivery_history_date')->paginate(10));
    }

    /**
     * Show the list of cancelled delivery by the delivery boy.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function cancelled_delivery($id)
    {
        $this->assertCourierActor($id);
        $order_query = Order::query();
        $order_query->where('delivery_status', 'cancelled');

        if (request()->has('date_range') && request()->date_range != null &&  request()->date_range != "") {
            $max_date = date('Y-m-d H:i:s');
            $min_date = date('Y-m-d 00:00:00');
            if (request()->date_range == "today") {
                $min_date = date('Y-m-d 00:00:00');
            } else if (request()->date_range == "this_week") {
                $min_date = date('Y-m-d 00:00:00', strtotime("-7 days"));
            } else if (request()->date_range == "this_month") {
                $min_date = date('Y-m-d 00:00:00', strtotime("-30 days"));
            }

            $order_query->where('delivery_history_date','>=',$min_date)->where('delivery_history_date','<=',$max_date);

        }

        if (request()->has('payment_type') && request()->payment_type != null &&  request()->payment_type != "") {

            if (request()->payment_type == "cod") {
                $order_query->where('payment_type','=','cash_on_delivery');
            } else if (request()->payment_type == "non-cod") {
                $order_query->where('payment_type','!=','cash_on_delivery');
            }

        }

        return new PurchaseHistoryMiniCollection($order_query->where('assign_delivery_boy', $id)->latest()->paginate(10));
    }

    /**
     * Show the list of today's collection by the delivery boy.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function collection($id)
    {
        $this->assertCourierActor($id);
        $collection_query = DeliveryHistory::query();
        $collection_query->where('delivery_status', 'delivered');
        $collection_query->where('payment_type', 'cash_on_delivery');

        return new DeliveryHistoryCollection($collection_query->where('delivery_boy_id', $id)->latest()->paginate(10));
    }

    public function earning($id)
    {
        $this->assertCourierActor($id);
        $collection_query = DeliveryHistory::query();
        $collection_query->where('delivery_status', 'delivered');

        return new DeliveryHistoryCollection($collection_query->where('delivery_boy_id', $id)->latest()->paginate(10));
    }

    public function collection_summary($id)
    {
        $this->assertCourierActor($id);
        $collection_query = DeliveryHistory::query();
        $collection_query->where('delivery_status', 'delivered');
        $collection_query->where('payment_type', 'cash_on_delivery');


        $today_date = date('Y-m-d');
        $yesterday_date = date('Y-m-d', strtotime("-1 day"));
        $today_date_formatted = date('d M, Y');
        $yesterday_date_formatted = date('d M,Y', strtotime("-1 day"));


        $today_collection = DeliveryHistory::where('delivery_status', 'delivered')
            ->where('payment_type', 'cash_on_delivery')
            ->where('delivery_boy_id', $id)
            ->where('created_at','like',"%$today_date%")
            ->sum('collection');

        $yesterday_collection = DeliveryHistory::where('delivery_status', 'delivered')
            ->where('payment_type', 'cash_on_delivery')
            ->where('delivery_boy_id', $id)
            ->where('created_at','like',"%$yesterday_date%")
            ->sum('collection');


        return response()->json([
            'today_date' => $today_date_formatted,
            'today_collection' => format_price($today_collection) ,
            'yesterday_date' => $yesterday_date_formatted,
            'yesterday_collection' => format_price($yesterday_collection) ,

        ]);
    }

    public function earning_summary($id)
    {
        $this->assertCourierActor($id);
        $collection_query = DeliveryHistory::query();
        $collection_query->where('delivery_status', 'delivered');

        $today_date = date('Y-m-d');
        $yesterday_date = date('Y-m-d', strtotime("-1 day"));
        $today_date_formatted = date('d M, Y');
        $yesterday_date_formatted = date('d M,Y', strtotime("-1 day"));


        $today_collection = DeliveryHistory::where('delivery_status', 'delivered')
            ->where('delivery_boy_id', $id)
            ->where('created_at','like',"%$today_date%")
            ->sum('earning');

        $yesterday_collection = DeliveryHistory::where('delivery_status', 'delivered')
            ->where('delivery_boy_id', $id)
            ->where('created_at','like',"%$yesterday_date%")
            ->sum('earning');


        return response()->json([
            'today_date' => $today_date_formatted,
            'today_earning' => format_price($today_collection) ,
            'yesterday_date' => $yesterday_date_formatted,
            'yesterday_earning' => format_price($yesterday_collection) ,

        ]);
    }

    /**
     * For only delivery boy while changing delivery status.
     * Call from order controller
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function change_delivery_status(Request $request) {
        $courier = auth()->user();
        abort_unless($courier && $courier->user_type === 'delivery_boy' && !(bool) $courier->banned, 403);
        $orderId = $request->input('order_id');
        $status = $request->input('status');
        abort_unless(filter_var($orderId, FILTER_VALIDATE_INT) !== false && (int) $orderId > 0, 422, 'A valid order is required.');
        abort_unless(is_string($status) && in_array($status, ['picked_up', 'on_the_way', 'delivered'], true), 422, 'A valid delivery status is required.');
        $data = ['order_id' => (int) $orderId, 'status' => $status];

        $order = DB::transaction(function () use ($data, $courier) {
            $order = Order::query()->whereKey($data['order_id'])
                ->where('assign_delivery_boy', $courier->id)->lockForUpdate()->firstOrFail();
            $current = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
            abort_unless($current !== null && $current->canTransitionTo($data['status']), 422, 'This delivery status change is not allowed.');

            if ($current->value === $data['status']) {
                return $order->fresh();
            }

            $order->delivery_viewed = '0';
            $order->delivery_status = $data['status'];
            $order->delivery_history_date = now();
            if ($data['status'] === 'delivered') {
                $order->delivered_date = $order->delivered_date ?: now();
            }
            $order->save();

            OrderDetail::query()->where('order_id', $order->id)->update(['delivery_status' => $data['status']]);

            $history = new DeliveryHistory();
            $history->order_id = $order->id;
            $history->delivery_boy_id = $courier->id;
            $history->delivery_status = $data['status'];
            $history->payment_type = $order->payment_type;
            if ($data['status'] === 'delivered' && get_setting('delivery_boy_payment_type') === 'commission') {
                $earning = is_numeric(get_setting('delivery_boy_commission'))
                    ? number_format((float) get_setting('delivery_boy_commission'), 2, '.', '')
                    : '0.00';
                $history->earning = $earning;

                $deliveryBoy = DeliveryBoy::query()->where('user_id', $courier->id)->lockForUpdate()->first();
                if ($deliveryBoy) {
                    $deliveryBoy->total_earning = number_format((float) $deliveryBoy->total_earning + (float) $earning, 2, '.', '');
                    $deliveryBoy->save();
                }
            }
            if ($data['status'] === 'delivered' && $order->payment_type === 'cash_on_delivery' && $order->payment_status !== 'paid') {
                $history->collection = $order->grand_total;
            }
            $history->save();

            if ($data['status'] === 'delivered') {
                app(CourierCodCollection::class)->record($order->fresh(), $courier);
            }

            return $order->fresh();
        }, 3);

        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier','delivery_status_change')->first()->status == 1){
            try {
                SmsUtility::delivery_status_change($order->user->phone, $order);
            } catch (\Exception $e) {

            }
        }

        return response()->json([
            'result' => true,
            'message' => translate('Delivery status changed to ').ucwords(str_replace('_',' ',$request->status))
        ]);
    }

    public function cancel_request($id)
    {
        $courier = auth()->user();
        abort_unless($courier && $courier->user_type === 'delivery_boy' && !(bool) $courier->banned, 403);
        $order = Order::query()->whereKey($id)->where('assign_delivery_boy', $courier->id)->firstOrFail();
        abort_unless(in_array($order->delivery_status, ['pending', 'confirmed', 'picked_up'], true), 409, 'This delivery can no longer request cancellation.');

        $order->cancel_request = 1;
        $order->cancel_request_at = date('Y-m-d H:i:s');
        $order->save();

        return response()->json([
            'result' => true,
            'message' => translate('Requested for cancellation')
        ]);
    }

    public function details($id)
    {
        $courier = auth()->user();
        abort_unless($courier && $courier->user_type === 'delivery_boy' && !(bool) $courier->banned, 403);
        $order_detail = Order::where('id', $id)->where('assign_delivery_boy', $courier->id)->get();
        return new PurchaseHistoryCollection($order_detail);
    }

    public function items($id)
    {
        $courier = auth()->user();
        abort_unless($courier && $courier->user_type === 'delivery_boy' && !(bool) $courier->banned, 403);
        $order = Order::select('id')->where('id', $id)->where('assign_delivery_boy', $courier->id)->firstOrFail();
        $order_query = OrderDetail::where('order_id', $order->id);
        return new PurchaseHistoryItemsCollection($order_query->get());
    }

    private function assertCourierActor($id): void
    {
        $courier = auth()->user();
        abort_unless($courier && $courier->user_type === 'delivery_boy' && !(bool) $courier->banned
            && (int) $courier->getAuthIdentifier() === (int) $id, 404);
    }
}
