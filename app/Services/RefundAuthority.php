<?php

namespace App\Services;

use App\Models\RefundOperation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RefundAuthority
{
    private const PERMISSIONS = [
        'eligibility' => 'review_refund_requests',
        'funding' => 'approve_refund_funding',
        'execution' => 'execute_refund_payments',
        'appeal' => 'review_refund_appeals',
    ];

    public function decide(User $actor, RefundOperation $operation, string $authority, string $decision, string $reference, string $reason): object
    {
        abort_unless(Schema::hasTable('refund_authorizations'), 409, 'Refund authority storage is not ready.');
        abort_unless(isset(self::PERMISSIONS[$authority]) && in_array($decision, ['approve', 'reject'], true), 422);
        abort_unless($actor->getAuthIdentifier() !== null && !$actor->banned && $actor->can(self::PERMISSIONS[$authority]), 403);
        abort_unless(preg_match('/^[A-Za-z0-9:_-]{1,120}$/D', $reference) === 1, 422);
        $reason = trim($reason);
        abort_unless($reason !== '' && strlen($reason) <= 5000, 422);

        return DB::transaction(function () use ($actor, $operation, $authority, $decision, $reference, $reason) {
            $operation = RefundOperation::whereKey($operation->id)->lockForUpdate()->firstOrFail();
            $existing = DB::table('refund_authorizations')->where('decision_reference', $reference)->first();
            if ($existing) {
                abort_unless((int) $existing->refund_operation_id === (int) $operation->id && (int) $existing->actor_id === (int) $actor->getAuthIdentifier()
                    && $existing->authority === $authority && $existing->decision === $decision && $existing->reason === $reason, 409, 'Decision reference conflict.');
                return $existing;
            }
            $decisions = DB::table('refund_authorizations')->where('refund_operation_id', $operation->id)->lockForUpdate()->get();
            abort_unless(!$decisions->contains(fn ($row) => $row->authority === $authority), 409, 'This authority already decided.');
            if (in_array($authority, ['funding', 'execution'], true)) {
                $eligibility = $decisions->firstWhere('authority', 'eligibility');
                abort_unless($eligibility && $eligibility->decision === 'approve', 409, 'Eligibility approval is required first.');
            }
            if ($authority === 'execution') {
                $funding = $decisions->firstWhere('authority', 'funding');
                abort_unless($funding && $funding->decision === 'approve', 409, 'Funding approval is required first.');
            }
            if (in_array($authority, ['funding', 'execution', 'appeal'], true)) {
                abort_unless(!$decisions->contains(fn ($row) => (int) $row->actor_id === (int) $actor->getAuthIdentifier()), 409, 'Independent staff authority required.');
            }
            $id = DB::table('refund_authorizations')->insertGetId([
                'refund_operation_id' => $operation->id, 'actor_id' => $actor->getAuthIdentifier(), 'authority' => $authority,
                'decision' => $decision, 'decision_reference' => $reference, 'reason' => $reason, 'created_at' => now(),
            ]);
            return DB::table('refund_authorizations')->find($id);
        }, 3);
    }
}
