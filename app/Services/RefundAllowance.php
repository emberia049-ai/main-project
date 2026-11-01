<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\RefundEntitlement;
use App\Models\RefundAllocationSnapshot;
use App\Models\RefundOperation;
use App\Models\RefundRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Internal monetary boundary. Never pass HTTP amounts or unverified provider events here. */
class RefundAllowance
{
    private const CONSUMING = ['reserved', 'funding_pending', 'funded', 'submitted', 'outcome_unknown', 'confirmed'];

    public function ready(): bool
    {
        foreach (['refund_entitlements', 'refund_operations', 'refund_operation_events', 'refund_funding_evidence', 'refund_execution_evidence', 'refund_submission_evidence'] as $table) {
            if (!Schema::hasTable($table)) { return false; }
        }
        return true;
    }

    /** Keep unsupported legacy/policy cases review-only; do not guess a net entitlement. */
    public function reserveClaim(RefundRequest $claim): ?RefundOperation
    {
        if (!$this->ready()) { return null; }
        abort_unless($claim->exists && $claim->id, 409, 'Persisted review case required.');
        return $this->locked($claim->order_detail_id, function ($line, $order, $entitlement) use ($claim) {
            abort_unless((int) $claim->user_id === (int) $order->user_id && (int) $claim->order_id === (int) $order->id && (int) $claim->seller_id === (int) $line->seller_id, 409, 'Refund identity requires review.');
            $existing = RefundOperation::where('refund_request_id', $claim->id)->lockForUpdate()->first();
            if ($existing) {
                abort_unless($entitlement && (int) $existing->refund_entitlement_id === (int) $entitlement->id, 409);
                return $existing;
            }
            // Never silently retrofit historical claims into a new financial ledger.
            if (!$claim->wasRecentlyCreated) { return null; }
            if (!$entitlement || !$this->eligible($entitlement)) { return null; }
            $remaining = $this->remaining($entitlement);
            if ($remaining === '0') { return null; }
            $amount = $remaining;
            if (Schema::hasTable('refund_allocation_snapshots')) {
                $snapshot = RefundAllocationSnapshot::where('order_detail_id', $line->id)->lockForUpdate()->first();
                if ($snapshot) {
                    abort_unless($snapshot->allocation_reference === $entitlement->allocation_reference, 409, 'Verified quantity allocation required.');
                    $quantity = (int) ($claim->requested_quantity ?: $snapshot->quantity);
                    abort_unless($quantity >= 1 && $quantity <= (int) $snapshot->quantity, 409, 'Requested quantity requires review.');
                    $units = $snapshot->unit_net_minor;
                    abort_unless(is_array($units) && count($units) === (int) $snapshot->quantity, 409, 'Saved unit allocation requires review.');
                    $amount = '0';
                    for ($i = 0; $i < $quantity; $i++) {
                        $this->amount((string) $units[$i]);
                        $amount = bcadd($amount, (string) $units[$i], 0);
                    }
                    abort_unless(bccomp($amount, $remaining, 0) <= 0, 409, 'Requested quantity exceeds available allowance.');
                } else {
                    // Current policy entitlements are never valid without their immutable allocation row.
                    // Earlier separately verified policy versions retain their original whole-line semantics.
                    abort_unless($entitlement->policy_reference !== RefundPolicy::REFERENCE, 409, 'Verified quantity allocation required.');
                }
            }
            $this->requireTrackedHistory((int) $line->id, (int) $claim->id);
            return $this->insert($entitlement, 'claim:'.$claim->id, 'refund', $amount, (int) $claim->id);
        });
    }

    /** For approved internal refund/dispute adapters. Keys and amounts must be server/evidence-derived. */
    public function reserve(int $lineId, string $key, string $kind, string $amount): RefundOperation
    {
        $this->amount($amount);
        abort_unless(in_array($kind, ['refund', 'chargeback'], true) && preg_match('/^[A-Za-z0-9:_-]{1,120}$/D', $key), 422);
        return $this->locked($lineId, function ($line, $order, $entitlement) use ($key, $kind, $amount) {
            abort_unless($entitlement, 409, 'Verified net entitlement required.');
            $existing = RefundOperation::where('operation_key', $key)->lockForUpdate()->first();
            if ($existing) {
                abort_unless((int) $existing->refund_entitlement_id === (int) $entitlement->id && $existing->kind === $kind && $existing->amount_minor === $amount, 409, 'Operation key conflict.');
                return $existing;
            }
            // Existing external disputes still consume capacity after a discretionary window expires.
            abort_unless($kind === 'chargeback' || $this->eligible($entitlement), 409, 'Eligibility review required.');
            abort_unless(bccomp($amount, $this->remaining($entitlement), 0) <= 0, 409, 'Refund allowance unavailable; reconciliation required.');
            $this->requireTrackedHistory((int) $line->id);
            return $this->insert($entitlement, $key, $kind, $amount);
        });
    }

    /** No route calls this method. Call only after separate action authorization and evidence verification. */
    public function transition(int $lineId, string $key, string $next, string $eventKey, string $evidence, ?string $owner = null): RefundOperation
    {
        abort_unless(preg_match('/^[A-Za-z0-9:_-]{1,120}$/D', $eventKey) && trim($evidence) !== '' && strlen($evidence) <= 255, 422);
        return $this->locked($lineId, function ($line, $order, $entitlement) use ($key, $next, $eventKey, $evidence, $owner) {
            abort_unless($entitlement, 409);
            $operation = RefundOperation::where('refund_entitlement_id', $entitlement->id)->where('operation_key', $key)->lockForUpdate()->firstOrFail();
            $events = DB::table('refund_operation_events');
            $prior = $events->where('event_key', $eventKey)->first();
            if ($prior) {
                abort_unless((int) $prior->refund_operation_id === (int) $operation->id && $prior->to_state === $next && $prior->evidence_reference === $evidence, 409, 'Event key conflict.');
                return $operation;
            }
            $allowed = match ($operation->state) {
                'reserved' => ['funding_pending', 'released'],
                'funding_pending' => ['funded', 'released'],
                'funded' => ['submitted', 'released'],
                'submitted' => ['outcome_unknown', 'confirmed', 'released'],
                'outcome_unknown' => ['confirmed', 'released'],
                default => [],
            };
            if ($operation->kind === 'chargeback' && $operation->state === 'reserved') { $allowed = ['outcome_unknown', 'confirmed', 'released']; }
            abort_unless(in_array($next, $allowed, true), 409, 'Invalid refund transition.');
            if ($next === 'funding_pending') {
                abort_unless(is_string($owner) && trim($owner) !== '' && strlen($owner) <= 255, 422, 'An accountable funding owner is required.');
                $operation->owner_reference = $owner;
            }
            if (in_array($next, ['funded', 'submitted'], true)) {
                $funding = DB::table('refund_funding_evidence')->where('refund_operation_id', $operation->id)->first();
                abort_unless($funding && $funding->verified_at && (int) $funding->seller_id === (int) $entitlement->seller_id
                    && (string) $funding->amount_minor === $operation->amount_minor && $funding->currency === $entitlement->currency
                    && trim($funding->reference) !== '', 409, 'Verified seller-specific funding required.');
                if ($next === 'funded') { abort_unless($evidence === $funding->reference, 409); }
            }
            $submission = DB::table('refund_submission_evidence')->where('refund_operation_id', $operation->id)->first();
            if ($next === 'submitted') {
                abort_unless($submission && $submission->authorized_at && (string) $submission->amount_minor === $operation->amount_minor
                    && $submission->currency === $entitlement->currency && $submission->payment_reference === $entitlement->payment_reference
                    && trim($submission->provider_account_reference) !== '' && trim($submission->provider_operation_reference) !== ''
                    && $submission->reference === $evidence, 409, 'Durable original refund attempt required.');
            }
            if ($next === 'confirmed' || ($next === 'released' && in_array($operation->state, ['submitted', 'outcome_unknown'], true))) {
                $execution = DB::table('refund_execution_evidence')->where('refund_operation_id', $operation->id)->where('reference', $evidence)->first();
                $outcome = $next === 'confirmed' ? 'confirmed' : 'failed';
                abort_unless($execution && $execution->verified_at && $execution->outcome === $outcome
                    && (string) $execution->amount_minor === $operation->amount_minor && $execution->currency === $entitlement->currency
                    && $execution->payment_reference === $entitlement->payment_reference
                    && trim($execution->provider_account_reference) !== '' && trim($execution->provider_operation_reference) !== '', 409, 'Authoritative original-operation outcome required.');
                if ($operation->kind === 'refund') {
                    abort_unless($submission && $submission->provider_account_reference === $execution->provider_account_reference
                        && $submission->provider_operation_reference === $execution->provider_operation_reference, 409, 'Outcome does not match the original refund attempt.');
                }
                $priorOutcomes = DB::table('refund_execution_evidence')->where('refund_operation_id', $operation->id)->get();
                foreach ($priorOutcomes as $priorOutcome) {
                    abort_unless($priorOutcome->provider_account_reference === $execution->provider_account_reference
                        && $priorOutcome->provider_operation_reference === $execution->provider_operation_reference
                        && $priorOutcome->outcome === $outcome, 409, 'Conflicting provider outcomes require reconciliation.');
                }
            }
            // Submitted evidence must identify an already funded authorized original/approved route.
            // Unknown outcomes cannot be resubmitted. Resolve the original operation first.
            $events->insert(['refund_operation_id' => $operation->id, 'event_key' => $eventKey, 'from_state' => $operation->state, 'to_state' => $next, 'evidence_reference' => $evidence, 'created_at' => now()]);
            $operation->state = $next; $operation->save();
            return $operation;
        });
    }

    public function summary(RefundRequest $claim): array
    {
        if (!$this->ready()) { return ['state' => 'review_required']; }
        $row = DB::table('refund_operations as r')->join('refund_entitlements as e', 'e.id', '=', 'r.refund_entitlement_id')
            ->where('r.refund_request_id', $claim->id)->where('e.order_detail_id', $claim->order_detail_id)
            ->where('e.order_id', $claim->order_id)->where('e.user_id', $claim->user_id)->where('e.seller_id', $claim->seller_id)
            ->select('r.state', 'r.amount_minor', 'e.currency', 'e.currency_exponent')->first();
        return $row ? ['state' => $row->state, 'amount_minor' => (string) $row->amount_minor, 'currency' => $row->currency, 'currency_exponent' => (int) $row->currency_exponent] : ['state' => 'review_required'];
    }

    private function locked(int $lineId, callable $callback)
    {
        // Lookup only server-selected identity, then follow the same order -> line -> entitlement lock order as intake.
        $line = OrderDetail::findOrFail($lineId);
        return DB::transaction(function () use ($line, $lineId, $callback) {
            $order = Order::whereKey($line->order_id)->lockForUpdate()->firstOrFail();
            $line = OrderDetail::where('order_id', $order->id)->whereKey($lineId)->lockForUpdate()->firstOrFail();
            $entitlement = RefundEntitlement::where('order_detail_id', $lineId)->lockForUpdate()->first();
            if ($entitlement) {
                abort_unless((int) $entitlement->order_id === (int) $order->id && (int) $entitlement->user_id === (int) $order->user_id && (int) $entitlement->seller_id === (int) $line->seller_id, 409, 'Entitlement identity requires reconciliation.');
                $this->amount($entitlement->net_minor);
                abort_unless(preg_match('/^[A-Z]{3}$/D', $entitlement->currency) && in_array((int) $entitlement->currency_exponent, [0, 1, 2, 3, 4], true), 409);
                foreach (['payment_reference', 'allocation_reference', 'policy_reference', 'eligibility_reference', 'verified_at'] as $field) {
                    abort_unless($entitlement->$field !== null && trim((string) $entitlement->$field) !== '', 409, 'Verified entitlement evidence required.');
                }
            }
            return $callback($line, $order, $entitlement);
        }, 3);
    }

    private function eligible(RefundEntitlement $entitlement): bool
    {
        // A verified entitlement may be policy-approved without an expiry (for example,
        // warranty or non-excludable remedies). Missing entitlement remains review-only.
        return $entitlement->eligible_until === null || now()->lessThanOrEqualTo($entitlement->eligible_until);
    }

    private function remaining(RefundEntitlement $entitlement): string
    {
        // Sum rows while holding the stable entitlement lock; no binary floats or unsigned underflow.
        $used = '0';
        foreach (RefundOperation::where('refund_entitlement_id', $entitlement->id)->lockForUpdate()->get() as $operation) {
            abort_unless(in_array($operation->state, [...self::CONSUMING, 'released'], true), 409, 'Unknown refund state requires reconciliation.');
            $this->amount($operation->amount_minor);
            if (in_array($operation->state, self::CONSUMING, true)) { $used = bcadd($used, $operation->amount_minor, 0); }
        }
        abort_unless(bccomp($used, $entitlement->net_minor, 0) <= 0, 409, 'Existing obligations exceed saved entitlement.');
        return bcsub($entitlement->net_minor, $used, 0);
    }

    private function insert(RefundEntitlement $entitlement, string $key, string $kind, string $amount, ?int $claimId = null): RefundOperation
    {
        $operation = new RefundOperation();
        $operation->refund_entitlement_id = $entitlement->id; $operation->refund_request_id = $claimId;
        $operation->operation_key = $key; $operation->kind = $kind; $operation->amount_minor = $amount; $operation->state = 'reserved';
        $operation->save();
        DB::table('refund_operation_events')->insert(['refund_operation_id' => $operation->id, 'event_key' => 'reserve:'.$operation->id, 'from_state' => null, 'to_state' => 'reserved', 'evidence_reference' => $entitlement->allocation_reference, 'created_at' => now()]);
        return $operation;
    }

    private function requireTrackedHistory(int $lineId, ?int $newClaimId = null): void
    {
        $untracked = RefundRequest::where('order_detail_id', $lineId)
            ->when($newClaimId !== null, fn ($query) => $query->where('id', '<>', $newClaimId))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('refund_operations')->whereColumn('refund_operations.refund_request_id', 'refund_requests.id'))
            ->lockForUpdate()->first(['id']);
        abort_unless(!$untracked, 409, 'Unreconciled historical refund claims require review.');
    }

    private function amount(string $value): void
    {
        abort_unless(preg_match('/^[1-9][0-9]{0,17}$/D', $value) === 1, 409, 'A positive canonical integer minor-unit amount is required.');
    }
}
