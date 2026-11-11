<?php

namespace App\Services;

use InvalidArgumentException;

class PlatformLedger
{
    /**
     * Split one merchandise line into store margin, upstream net, and platform fee.
     * Amounts are integer paisa. Discount is taken from store margin, then upstream net, then the platform fee.
     * Tax and shipping are not part of this split.
     *
     * @return array{store_minor: int, upstream_minor: int, platform_minor: int}
     */
    public function settle(int $customerMinor, int $upstreamMinor, int $platformFeeMinor, int $discountMinor): array
    {
        foreach ([
            'customer merchandise' => $customerMinor,
            'upstream merchandise' => $upstreamMinor,
            'platform fee' => $platformFeeMinor,
            'discount' => $discountMinor,
        ] as $name => $amount) {
            if ($amount < 0) {
                throw new InvalidArgumentException($name . ' cannot be negative.');
            }
        }

        if ($upstreamMinor > $customerMinor) {
            throw new InvalidArgumentException('Store merchandise is below upstream merchandise.');
        }

        if ($platformFeeMinor > $upstreamMinor) {
            throw new InvalidArgumentException('Platform fee exceeds upstream merchandise.');
        }

        $store = $customerMinor - $upstreamMinor;
        $upstreamNet = $upstreamMinor - $platformFeeMinor;
        $platform = $platformFeeMinor;
        $remaining = $discountMinor;

        $storeTake = min($store, $remaining);
        $store -= $storeTake;
        $remaining -= $storeTake;

        $upstreamTake = min($upstreamNet, $remaining);
        $upstreamNet -= $upstreamTake;
        $remaining -= $upstreamTake;

        $platformTake = min($platform, $remaining);
        $platform -= $platformTake;

        return [
            'store_minor' => $store,
            'upstream_minor' => $upstreamNet,
            'platform_minor' => $platform,
        ];
    }
}
