<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;

class WalletOrderRefund
{
    public function refundIfWalletPaid(Order $order, ?User $actor = null): bool
    {
        if ($order->payment_type !== 'wallet' || $order->payment_status !== 'paid') return true;

        $wallet = Wallet::accountFor((int) $order->user_id, true, true);
        if (!$wallet) return false;

        return Wallet::credit([
            'wallet_id' => $wallet->id,
            'user_id' => (int) $order->user_id,
            'amount' => $order->grand_total,
            'source' => 'order_cancel_refund:'.$order->id,
            'sourceUserId' => $actor ? (int) $actor->getAuthIdentifier() : null,
            'description' => 'Wallet refund for cancelled order #'.$order->id,
        ]);
    }
}
