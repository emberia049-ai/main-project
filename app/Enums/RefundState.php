<?php

namespace App\Enums;

/**
 * RefundState
 *
 * Explicit BackedEnum governing both customer refund intake and high-reliability
 * refund operations/allowance ledger transitions.
 *
 * Provides bidirectional mapping between legacy integer codes (0, 1, 2) stored in
 * `refund_requests.refund_status` and string states stored in `refund_operations.state`.
 */
enum RefundState: string
{
    // --- Legacy / Buyer-Facing States ---
    case Pending  = 'pending';   // Legacy int: 0
    case Approved = 'approved';  // Legacy int: 1
    case Rejected = 'rejected';  // Legacy int: 2

    // --- High-Reliability Operation & Allowance States ---
    case Reserved        = 'reserved';
    case FundingPending  = 'funding_pending';
    case Funded          = 'funded';
    case Submitted       = 'submitted';
    case OutcomeUnknown  = 'outcome_unknown';
    case Confirmed       = 'confirmed';
    case Released        = 'released';
    case ReviewRequired  = 'review_required';

    /**
     * Allowed forward state transitions.
     *
     * @return array<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            // Buyer request lifecycle
            self::Pending         => [self::Approved, self::Rejected],
            self::Approved        => [], // Terminal for buyer intake
            self::Rejected        => [], // Terminal for buyer intake

            // Financial operation lifecycle (exact match with RefundAllowance authority matrix)
            self::Reserved        => [self::FundingPending, self::Released],
            self::FundingPending  => [self::Funded, self::Released],
            self::Funded          => [self::Submitted, self::Released],
            self::Submitted       => [self::OutcomeUnknown, self::Confirmed, self::Released],
            self::OutcomeUnknown  => [self::Confirmed, self::Released],
            self::Confirmed       => [], // Terminal: successful disbursement
            self::Released        => [], // Terminal: funds returned to seller/platform pool
            self::ReviewRequired  => [self::Confirmed, self::Released], // After manual audit
        };
    }

    /**
     * Check if transitioning to target state is permissible.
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
     * Map to legacy integer for `refund_requests.refund_status`.
     */
    public function toLegacy(): int
    {
        return match ($this) {
            self::Pending, self::Reserved, self::FundingPending,
            self::Funded, self::Submitted, self::OutcomeUnknown => 0, // Unprocessed / In Progress
            self::Approved, self::Confirmed                     => 1, // Approved / Disbursed
            self::Rejected, self::Released, self::ReviewRequired => 2, // Rejected / Released
        };
    }

    /**
     * Map from legacy integer or string code.
     */
    public static function fromLegacy(int|string|null $status): ?self
    {
        if ($status === null) {
            return null;
        }

        if (is_numeric($status)) {
            return match ((int) $status) {
                0 => self::Pending,
                1 => self::Approved,
                2 => self::Rejected,
                default => null,
            };
        }

        return self::tryFromLoose((string) $status);
    }

    /**
     * Human-readable label for UI / Storefront / Admin / Invoices.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending         => 'Refund Requested',
            self::Approved        => 'Refund Approved',
            self::Rejected        => 'Refund Rejected',
            self::Reserved        => 'Allowance Reserved',
            self::FundingPending  => 'Awaiting Funding',
            self::Funded          => 'Funded',
            self::Submitted       => 'Disbursement Submitted',
            self::OutcomeUnknown  => 'Awaiting Gateway Confirmation',
            self::Confirmed       => 'Refund Completed',
            self::Released        => 'Allowance Released',
            self::ReviewRequired  => 'Audit Review Required',
        };
    }

    /**
     * Badge CSS class for Blade & Inertia dashboards.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending, self::Reserved, self::FundingPending => 'badge-soft-warning',
            self::Funded, self::Submitted, self::OutcomeUnknown  => 'badge-soft-info',
            self::Approved, self::Confirmed                      => 'badge-soft-success',
            self::Rejected, self::Released                      => 'badge-soft-danger',
            self::ReviewRequired                                => 'badge-soft-dark',
        };
    }

    /**
     * Terminal check.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [self::Approved, self::Rejected, self::Confirmed, self::Released], true);
    }

    /**
     * Loose string parser.
     */
    public static function tryFromLoose(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = strtolower(trim($value));

        if (is_numeric($normalized)) {
            return self::fromLegacy((int) $normalized);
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
