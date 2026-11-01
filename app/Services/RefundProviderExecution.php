<?php

namespace App\Services;

use App\Contracts\RefundProvider;
use App\Models\RefundOperation;
use Illuminate\Support\Facades\DB;

/** Coordinates a separately approved refund with a provider without holding DB locks during network calls. */
class RefundProviderExecution
{
    public function __construct(private RefundAllowance $allowance)
    {
    }

    public function submit(int $operationId, RefundProvider $provider): object
    {
        $instruction = DB::transaction(fn () => $this->authorizedInstruction($operationId, true), 3);
        if ($instruction['already_submitted'] ?? false) { return RefundOperation::findOrFail($operationId); }
        $result = $provider->submit($instruction); // Network boundary: deliberately outside the transaction.
        $result = $this->result($result, $instruction, ['submitted']);

        return DB::transaction(function () use ($operationId, $instruction, $result) {
            $operation = RefundOperation::whereKey($operationId)->lockForUpdate()->firstOrFail();
            $existing = DB::table('refund_submission_evidence')->where('refund_operation_id', $operation->id)->lockForUpdate()->first();
            if ($existing) {
                $this->sameSubmission($existing, $result, $instruction);
                return $operation;
            }
            abort_unless($operation->state === 'funded', 409, 'Refund is no longer ready for submission.');
            DB::table('refund_submission_evidence')->insert([
                'refund_operation_id' => $operation->id, 'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'],
                'provider_account_reference' => $result['provider_account_reference'],
                'provider_operation_reference' => $result['provider_operation_reference'], 'payment_reference' => $instruction['payment_reference'],
                'reference' => $result['evidence_reference'], 'authorized_at' => now(),
            ]);
            return $this->allowance->transition((int) $instruction['order_detail_id'], $operation->operation_key, 'submitted',
                'provider-submit:'.$operation->id, $result['evidence_reference']);
        }, 3);
    }

    public function reconcile(int $operationId, RefundProvider $provider): object
    {
        $instruction = DB::transaction(fn () => $this->authorizedInstruction($operationId, false), 3);
        if ($instruction['already_terminal'] ?? false) { return RefundOperation::findOrFail($operationId); }
        $result = $provider->reconcile($instruction); // Network boundary: deliberately outside the transaction.
        $result = $this->result($result, $instruction, ['confirmed', 'failed', 'outcome_unknown']);

        return DB::transaction(function () use ($operationId, $instruction, $result) {
            $operation = RefundOperation::whereKey($operationId)->lockForUpdate()->firstOrFail();
            if ($result['state'] === 'outcome_unknown') {
                if ($operation->state === 'outcome_unknown') { return $operation; }
                abort_unless($operation->state === 'submitted', 409, 'Only the submitted original operation can become unknown.');
                return $this->allowance->transition((int) $instruction['order_detail_id'], $operation->operation_key, 'outcome_unknown',
                    'provider-reconcile:'.$operation->id.':'.hash('sha256', $result['evidence_reference']), $result['evidence_reference']);
            }
            $reference = $result['evidence_reference'];
            DB::table('refund_execution_evidence')->insertOrIgnore([
                'refund_operation_id' => $operation->id, 'amount_minor' => $instruction['amount_minor'], 'currency' => $instruction['currency'],
                'provider_account_reference' => $result['provider_account_reference'],
                'provider_operation_reference' => $result['provider_operation_reference'], 'payment_reference' => $instruction['payment_reference'],
                'outcome' => $result['state'], 'reference' => $reference, 'verified_at' => now(),
            ]);
            $next = $result['state'] === 'confirmed' ? 'confirmed' : 'released';
            if ($operation->state === $next) { return $operation; }
            return $this->allowance->transition((int) $instruction['order_detail_id'], $operation->operation_key, $next,
                'provider-reconcile:'.$operation->id.':'.hash('sha256', $reference), $reference);
        }, 3);
    }

    private function authorizedInstruction(int $operationId, bool $submission): array
    {
        $operation = RefundOperation::whereKey($operationId)->lockForUpdate()->firstOrFail();
        $attempt = DB::table('refund_submission_evidence')->where('refund_operation_id', $operation->id)->first();
        if ($submission) {
            abort_unless($operation->state === 'funded' || ($attempt && in_array($operation->state, ['submitted', 'outcome_unknown', 'confirmed', 'released'], true)),
                409, 'Funded refund or durable original attempt required.');
        } else {
            abort_unless($attempt && in_array($operation->state, ['submitted', 'outcome_unknown', 'confirmed', 'released'], true),
                409, 'Submitted original refund required.');
        }
        $entitlement = DB::table('refund_entitlements')->where('id', $operation->refund_entitlement_id)->lockForUpdate()->first();
        abort_unless($entitlement, 409, 'Verified entitlement required.');
        $decisions = DB::table('refund_authorizations')->where('refund_operation_id', $operation->id)->get()->keyBy('authority');
        foreach (['eligibility', 'funding', 'execution'] as $authority) {
            abort_unless(isset($decisions[$authority]) && $decisions[$authority]->decision === 'approve', 409, "Approved $authority authority required.");
        }
        abort_unless($decisions->pluck('actor_id')->unique()->count() === 3, 409, 'Independent refund authorities required.');
        $funding = DB::table('refund_funding_evidence')->where('refund_operation_id', $operation->id)->first();
        abort_unless($funding && (string) $funding->amount_minor === $operation->amount_minor && $funding->currency === $entitlement->currency
            && (int) $funding->seller_id === (int) $entitlement->seller_id, 409, 'Verified seller funding required.');

        $instruction = ['payment_reference' => $entitlement->payment_reference, 'amount_minor' => $operation->amount_minor,
            'currency' => $entitlement->currency, 'idempotency_key' => 'refund:operation:'.$operation->id,
            'order_detail_id' => (int) $entitlement->order_detail_id];
        if ($attempt) {
            abort_unless($attempt && $attempt->payment_reference === $instruction['payment_reference']
                && (string) $attempt->amount_minor === $instruction['amount_minor'] && $attempt->currency === $instruction['currency'], 409,
                'Durable original refund attempt required.');
            $instruction['provider_operation_reference'] = $attempt->provider_operation_reference;
            $instruction['expected_provider_account_reference'] = $attempt->provider_account_reference;
        }
        if ($submission && $attempt) { $instruction['already_submitted'] = true; }
        if (!$submission && in_array($operation->state, ['confirmed', 'released'], true)) { $instruction['already_terminal'] = true; }
        return $instruction;
    }

    private function result(array $result, array $instruction, array $states): array
    {
        foreach (['state', 'provider_account_reference', 'provider_operation_reference', 'payment_reference', 'amount_minor', 'currency', 'evidence_reference'] as $field) {
            abort_unless(isset($result[$field]) && is_scalar($result[$field]) && trim((string) $result[$field]) !== '' && strlen((string) $result[$field]) <= 255, 502, "Invalid provider $field.");
        }
        abort_unless(in_array($result['state'], $states, true)
            && $result['payment_reference'] === $instruction['payment_reference']
            && (string) $result['amount_minor'] === $instruction['amount_minor']
            && $result['currency'] === $instruction['currency'], 409, 'Provider result does not match the authorized refund.');
        if (isset($instruction['provider_operation_reference'])) {
            abort_unless($result['provider_operation_reference'] === $instruction['provider_operation_reference']
                && $result['provider_account_reference'] === $instruction['expected_provider_account_reference'], 409,
                'Provider result does not match the original attempt.');
        }
        return $result;
    }

    private function sameSubmission(object $existing, array $result, array $instruction): void
    {
        abort_unless($existing->provider_account_reference === $result['provider_account_reference']
            && $existing->provider_operation_reference === $result['provider_operation_reference']
            && $existing->payment_reference === $instruction['payment_reference']
            && (string) $existing->amount_minor === $instruction['amount_minor'] && $existing->currency === $instruction['currency']
            && $existing->reference === $result['evidence_reference'], 409, 'Original refund attempt conflict.');
    }
}
