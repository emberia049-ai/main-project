<?php

namespace Tests\Unit;

use App\Services\PlatformLedger;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PlatformLedgerTest extends TestCase
{
    private PlatformLedger $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledger = new PlatformLedger();
    }

    public function test_split_conserves_customer_merchandise_without_tax_or_shipping(): void
    {
        $split = $this->ledger->settle(1150000, 1000000, 100000, 0);

        $this->assertSame(150000, $split['store_minor']);
        $this->assertSame(900000, $split['upstream_minor']);
        $this->assertSame(100000, $split['platform_minor']);
        $this->assertSame(1150000, $split['store_minor'] + $split['upstream_minor'] + $split['platform_minor']);
    }

    public function test_discount_eats_store_margin_then_upstream_then_platform_fee(): void
    {
        $storeOnly = $this->ledger->settle(1150000, 1000000, 100000, 20000);
        $this->assertSame(130000, $storeOnly['store_minor']);
        $this->assertSame(900000, $storeOnly['upstream_minor']);
        $this->assertSame(100000, $storeOnly['platform_minor']);
        $this->assertSame(1130000, array_sum($storeOnly));

        $intoUpstream = $this->ledger->settle(1150000, 1000000, 100000, 200000);
        $this->assertSame(0, $intoUpstream['store_minor']);
        $this->assertSame(850000, $intoUpstream['upstream_minor']);
        $this->assertSame(100000, $intoUpstream['platform_minor']);
        $this->assertSame(950000, array_sum($intoUpstream));

        $intoPlatform = $this->ledger->settle(1150000, 1000000, 100000, 1100000);
        $this->assertSame(0, $intoPlatform['store_minor']);
        $this->assertSame(0, $intoPlatform['upstream_minor']);
        $this->assertSame(50000, $intoPlatform['platform_minor']);
        $this->assertSame(50000, array_sum($intoPlatform));

        $exhausted = $this->ledger->settle(1150000, 1000000, 100000, 2000000);
        $this->assertSame(0, array_sum($exhausted));
    }

    public function test_negative_or_inverted_merchandise_is_rejected(): void
    {
        try {
            $this->ledger->settle(100, 150, 10, 0);
            $this->fail('Store price below upstream was accepted.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('below upstream', $e->getMessage());
        }

        try {
            $this->ledger->settle(1000, 100, 150, 0);
            $this->fail('Platform fee above upstream was accepted.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('exceeds upstream', $e->getMessage());
        }

        try {
            $this->ledger->settle(100, 50, 10, -1);
            $this->fail('Negative discount was accepted.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('negative', $e->getMessage());
        }
    }
}
