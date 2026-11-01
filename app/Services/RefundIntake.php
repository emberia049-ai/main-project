<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\RefundRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RefundIntake
{
    public function buyer(?User $user): User
    {
        abort_unless($user && $user->getAuthIdentifier() !== null && !$user->banned, 403);

        return $user;
    }

    public function ownedLine(?User $user, $id, bool $lock = false): OrderDetail
    {
        $user = $this->buyer($user);
        $this->requireId($id);
        $query = OrderDetail::whereHas('order', fn ($order) => $order->where('user_id', $user->getAuthIdentifier()));
        if ($lock) { $query->lockForUpdate(); }

        return $query->findOrFail($id);
    }

    public function ownedClaim(?User $user, $id): RefundRequest
    {
        $user = $this->buyer($user);
        $this->requireId($id);

        return $this->claims($user)->findOrFail($id);
    }

    public function claims(?User $user): Builder
    {
        $user = $this->buyer($user);

        return RefundRequest::where('user_id', $user->getAuthIdentifier())
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->getAuthIdentifier()))
            ->whereHas('orderDetail', fn ($line) => $line
                ->whereColumn('order_details.order_id', 'refund_requests.order_id')
                ->whereColumn('order_details.seller_id', 'refund_requests.seller_id'));
    }

    public function submit(?User $user, $lineId, $reason, $quantity = null, $reasonCode = 'other'): array
    {
        $line = $this->ownedLine($user, $lineId);
        $quantity ??= $line->getRawOriginal('quantity') ?? 1;
        $reasonCode = app(RefundPolicy::class)->normalizeReason($reasonCode);
        app(Factory::class)->make(
            ['reason' => $reason, 'quantity' => $quantity],
            ['reason' => 'required|string|max:5000', 'quantity' => 'required|integer|min:1|max:'.max(1, (int) $line->getRawOriginal('quantity'))]
        )->validate();

        return DB::transaction(function () use ($user, $line, $lineId, $reason, $quantity, $reasonCode) {
            // Stable parent then line locks coordinate all buyer intake writers.
            Order::where('user_id', $user->getAuthIdentifier())->whereKey($line->order_id)->lockForUpdate()->firstOrFail();
            $line = $this->ownedLine($user, $lineId, true);
            if (RefundRequest::where('order_detail_id', $line->id)->exists()) {
                $existing = RefundRequest::where('order_detail_id', $line->id)
                    ->where('user_id', $user->getAuthIdentifier())->where('order_id', $line->order_id)
                    ->where('seller_id', $line->seller_id)->orderBy('id')->lockForUpdate()->first();
                // Do not disclose or overwrite inconsistent historical claims.
                abort_unless($existing, 409, 'Existing refund history requires review.');

                return ['claim' => $existing, 'created' => false];
            }
            $refund = new RefundRequest();
            $refund->user_id = $user->getAuthIdentifier();
            $refund->order_id = $line->order_id;
            $refund->order_detail_id = $line->id;
            $refund->seller_id = $line->seller_id;
            $refund->seller_approval = 0;
            $refund->admin_approval = 0;
            $refund->admin_seen = 0;
            $refund->refund_status = 0;
            $refund->requested_quantity = (int) $quantity;
            $refund->reason_code = $reasonCode;
            $refund->reason = $reason;
            // Preserve legacy review amount. This is not an approved net allowance.
            $refund->refund_amount = $this->legacyReviewAmount($line);
            $refund->save();
            // No verified snapshot means review-only. Never derive spendable allowance from legacy gross fields.
            app(RefundAllowance::class)->reserveClaim($refund);

            return ['claim' => $refund, 'created' => true];
        });
    }

    private function requireId($id): void
    {
        abort_unless((is_int($id) || is_string($id))
            && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);
    }

    private function legacyReviewAmount(OrderDetail $line): string
    {
        $price = (string) $line->getRawOriginal('price');
        $tax = (string) ($line->getRawOriginal('tax') ?? '0');
        foreach ([$price, $tax] as $value) {
            abort_unless(preg_match('/^\d{1,17}(?:\.\d{1,2})?$/D', $value) === 1, 409, 'Saved line amount requires review.');
        }
        $total = bcadd($price, $tax, 2);
        abort_unless(bccomp($total, '0', 2) > 0 && bccomp($total, '99999999999999999.99', 2) <= 0, 409, 'Saved line amount requires review.');

        return $total;
    }
}
