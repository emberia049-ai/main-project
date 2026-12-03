<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Models\DeliveryHistory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CourierAssignmentService
{
    public function assign(int $orderId, int $courierId): array
    {
        return DB::transaction(function () use ($orderId, $courierId): array {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $status = DeliveryStatus::tryFromLoose((string) $order->delivery_status);
            abort_unless($status && in_array($status, [DeliveryStatus::Pending, DeliveryStatus::Confirmed, DeliveryStatus::PickedUp], true), 409, 'A courier cannot be assigned to this order state.');

            $courier = User::query()
                ->whereKey($courierId)
                ->where('user_type', 'delivery_boy')
                ->where('banned', false)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $order->assign_delivery_boy === (int) $courier->id) {
                return ['order' => $order, 'deliveryBoy' => $courier, 'changed' => false];
            }

            $order->assign_delivery_boy = $courier->id;
            $order->delivery_history_date = now();
            $order->save();

            $history = new DeliveryHistory();
            $history->order_id = $order->id;
            $history->delivery_status = $order->delivery_status;
            $history->payment_type = $order->payment_type;
            $history->delivery_boy_id = $courier->id;
            $history->save();

            return ['order' => $order, 'deliveryBoy' => $courier, 'changed' => true];
        }, 3);
    }
}
