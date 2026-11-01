<?php


namespace App\Services;

use App\Models\Order;
use App\Models\User;

class TransactionService
{
    /**
     * Backward-compatible entry point. A caller must provide the authenticated
     * fulfilment seller; all money/state work is owned by DeliveryEarning.
     */
    public static function handleOrderDelivery(Order $order, User $actor): Order
    {
        return app(DeliveryEarning::class)->deliver((int) $order->id, $actor);
    }
}
