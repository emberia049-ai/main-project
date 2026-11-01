<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Facades\DB;

class SellerRefundReview
{
    public function claims(?User $actor)
    {
        abort_unless($actor && $actor->getAuthIdentifier() && !$actor->banned && $actor->user_type === 'seller', 403);
        return RefundRequest::where('seller_id', $actor->getAuthIdentifier())
            ->whereHas('order', fn ($order) => $order->whereColumn('orders.user_id', 'refund_requests.user_id'))
            ->whereHas('orderDetail', fn ($line) => $line->whereColumn('order_details.order_id', 'refund_requests.order_id')->whereColumn('order_details.seller_id', 'refund_requests.seller_id'));
    }

    public function owned(?User $actor, $id): RefundRequest
    {
        $query = $this->claims($actor);
        abort_unless((is_int($id) || is_string($id)) && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);
        return $query->findOrFail($id);
    }

    public function decide(?User $actor, $id, string $decision, $reason = null): RefundRequest
    {
        $claim = $this->owned($actor, $id);
        abort_unless(in_array($decision, ['approve', 'reject'], true), 422);
        if ($decision === 'reject') { app(Factory::class)->make(['reason' => $reason], ['reason' => 'required|string|max:5000'])->validate(); }
        return DB::transaction(function () use ($actor, $claim, $decision, $reason) {
            Order::whereKey($claim->order_id)->lockForUpdate()->firstOrFail();
            OrderDetail::whereKey($claim->order_detail_id)->lockForUpdate()->firstOrFail();
            $claim = $this->claims($actor)->whereKey($claim->id)->lockForUpdate()->firstOrFail();
            $value = $decision === 'approve' ? 1 : 2;
            if ((int) $claim->seller_approval === $value) { return $claim; }
            abort_unless((int) $claim->seller_approval === 0 && (int) $claim->refund_status === 0 && (int) $claim->admin_approval === 0, 409, 'Refund review is already decided.');
            $claim->seller_approval = $value;
            if ($decision === 'reject') { $claim->reject_reason = $reason; }
            // Seller input is not final approval, denial, funding or payment. Keep the case and allowance open.
            $claim->save();
            return $claim;
        }, 3);
    }
}
