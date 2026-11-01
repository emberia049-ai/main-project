<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class RefundPolicy
{
    public const REFERENCE = 'refund-policy-pk-v1-2026-10-26';
    public const REASONS = [
        'defective', 'damaged', 'wrong_item', 'incomplete', 'not_as_described',
        'non_delivery', 'warranty', 'change_of_mind', 'other',
    ];

    public function normalizeReason($reason): string
    {
        abort_unless(is_string($reason) && in_array($reason, self::REASONS, true), 422, 'Select a valid refund reason.');
        return $reason;
    }

    public function automaticDeadline($deliveredAt): CarbonImmutable
    {
        $delivered = CarbonImmutable::parse($deliveredAt);
        return $delivered->addDays(14);
    }

    /** Deterministic largest-remainder allocation; values are canonical non-negative integer strings. */
    public function allocate(string $total, array $weights): array
    {
        $this->nonNegative($total);
        abort_unless($weights !== [], 409, 'At least one allocation weight is required.');
        $sum = '0';
        foreach ($weights as $key => $weight) {
            abort_unless((is_int($key) || is_string($key)) && $key !== '', 409);
            $this->nonNegative((string) $weight);
            $sum = bcadd($sum, (string) $weight, 0);
        }
        abort_unless(bccomp($sum, '0', 0) > 0 || $total === '0', 409, 'Positive allocation requires positive weights.');
        if ($total === '0') { return array_fill_keys(array_keys($weights), '0'); }

        $allocated = []; $remainders = []; $used = '0';
        foreach ($weights as $key => $weight) {
            $product = bcmul($total, (string) $weight, 0);
            $allocated[$key] = bcdiv($product, $sum, 0);
            $remainders[$key] = bcmod($product, $sum);
            $used = bcadd($used, $allocated[$key], 0);
        }
        $left = (int) bcsub($total, $used, 0);
        $keys = array_keys($weights);
        usort($keys, function ($a, $b) use ($remainders) {
            $cmp = bccomp($remainders[$b], $remainders[$a], 0);
            return $cmp !== 0 ? $cmp : strcmp((string) $a, (string) $b);
        });
        for ($i = 0; $i < $left; $i++) {
            $key = $keys[$i % count($keys)];
            $allocated[$key] = bcadd($allocated[$key], '1', 0);
        }
        return $allocated;
    }

    private function nonNegative(string $value): void
    {
        abort_unless(preg_match('/^(?:0|[1-9][0-9]{0,17})$/D', $value) === 1, 409, 'Canonical integer minor units required.');
    }
}
