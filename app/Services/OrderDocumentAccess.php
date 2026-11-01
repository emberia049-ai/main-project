<?php

namespace App\Services;

use App\Models\CombinedOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class OrderDocumentAccess
{
    public function combined(?User $user, $id): CombinedOrder
    {
        $this->requireActiveUser($user);
        $query = CombinedOrder::query();
        if (!$this->canViewAllOrders($user)) {
            $query->where('user_id', $user->getAuthIdentifier());
        }

        return $query->findOrFail($id);
    }

    public function sellerOrder(?User $user, $id): CombinedOrder
    {
        $this->requireActiveUser($user);
        abort_unless($user->user_type === 'seller', 403);
        $order = Order::whereHas('orderDetails', $this->sellerLineScope($user))->findOrFail($id);
        $order->setRelation('orderDetails', $order->orderDetails()->where($this->sellerLineScope($user))->get());

        return $this->singleOrderDocument($order);
    }

    public function apiOrder(?User $user, $id): CombinedOrder
    {
        $this->requireActiveUser($user);
        $query = Order::query();
        if (!$this->canViewAllOrders($user)) {
            $query->where(function ($scope) use ($user) {
                $scope->where('user_id', $user->getAuthIdentifier());
                if ($user->user_type === 'seller') {
                    $scope->orWhereHas('orderDetails', $this->sellerLineScope($user));
                }
            });
        }

        $order = $query->findOrFail($id);
        if ($user->user_type === 'seller' && (string) $order->user_id !== (string) $user->getAuthIdentifier()) {
            $order->setRelation('orderDetails', $order->orderDetails()->where($this->sellerLineScope($user))->get());
        }

        return $this->singleOrderDocument($order);
    }

    private function requireActiveUser(?User $user): void
    {
        abort_unless($user && $user->getAuthIdentifier() !== null && !$user->banned, 403);
    }

    private function canViewAllOrders(User $user): bool
    {
        return $user->user_type === 'admin'
            || ($user->user_type === 'staff' && $user->can('view_order_details'));
    }

    private function singleOrderDocument(Order $order): CombinedOrder
    {
        $document = $order->combinedOrder()->where('user_id', $order->user_id)->firstOrFail();
        // The templates iterate this relation: never expose sibling sellers here.
        $document->setRelation('orders', new Collection([$order]));

        return $document;
    }

    private function sellerLineScope(User $user): \Closure
    {
        return function ($query) use ($user) {
            if ($user->seller_type === 'brand_partner') {
                $query->where('source_seller_id', $user->getAuthIdentifier());
            } elseif ($user->seller_type === 'seller_partner') {
                $query->where(function ($scope) use ($user) {
                    $scope->where('seller_id', $user->getAuthIdentifier())
                        ->orWhere('source_seller_id', $user->getAuthIdentifier());
                });
            } else {
                // Store and legacy sellers have their own selling lines only.
                $query->where('seller_id', $user->getAuthIdentifier());
            }
        };
    }
}
