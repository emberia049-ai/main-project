<?php

namespace App\Enums;

/**
 * DeliveryStatus
 *
 * Explicit BackedEnum governing order delivery & fulfillment transitions.
 * Values are 100% backward-compatible with database strings stored in
 * `orders.delivery_status` and `order_details.delivery_status`.
 */
enum DeliveryStatus: string
{
    case Pending   = 'pending';
    case Confirmed = 'confirmed';
    case PickedUp  = 'picked_up';
    case OnTheWay  = 'on_the_way';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * Map of allowed forward state transitions.
     *
     * @return array<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending   => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::PickedUp, self::Cancelled],
            self::PickedUp  => [self::OnTheWay, self::Cancelled],
            self::OnTheWay  => [self::Delivered, self::Cancelled],
            self::Delivered => [], // Terminal state: completed orders cannot transition
            self::Cancelled => [], // Terminal state: cancelled orders cannot be revived
        };
    }

    /**
     * Check if transitioning to the target status is permitted.
     */
    public function canTransitionTo(self|string $target): bool
    {
        $targetEnum = is_string($target) ? self::tryFromLoose($target) : $target;
        if ($targetEnum === null) {
            return false;
        }

        // Self-transition is a no-op (idempotent)
        if ($this === $targetEnum) {
            return true;
        }

        return in_array($targetEnum, $this->allowedTransitions(), true);
    }

    /**
     * Human-readable label for UI / Storefront / Admin / Invoices.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'Order Placed',
            self::Confirmed => 'Confirmed by Seller',
            self::PickedUp  => 'Picked Up by Courier',
            self::OnTheWay  => 'Out for Delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Badge CSS class for Blade & Inertia dashboards.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending   => 'badge-soft-warning',
            self::Confirmed => 'badge-soft-info',
            self::PickedUp  => 'badge-soft-primary',
            self::OnTheWay  => 'badge-soft-secondary',
            self::Delivered => 'badge-soft-success',
            self::Cancelled => 'badge-soft-danger',
        };
    }

    /**
     * Terminal check: delivered or cancelled.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /**
     * Cancellation check: can the customer or seller cancel at this stage?
     */
    public function isCancellable(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed, self::PickedUp], true);
    }

    /**
     * Robust parser accommodating legacy variants (e.g. 'on_delivery' alias).
     */
    public static function tryFromLoose(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = strtolower(trim($value));

        // Handle legacy alias
        if ($normalized === 'on_delivery') {
            return self::OnTheWay;
        }

        return self::tryFrom($normalized);
    }

    /**
     * Return all valid string values for validation rules.
     *
     * @return array<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
