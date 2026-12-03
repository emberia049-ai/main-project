<?php

namespace Tests\Isolated;

use App\Services\RefundPolicy;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundPolicyConservationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    /**
     * @param  int  $expectedCode
     * @param  string|null  $expectedMessage
     * @return void
     */
    private function assertAborts(int $expectedCode, ?string $expectedMessage, callable $action): void
    {
        try {
            $action();
            self::fail('Expected HttpException with code ' . $expectedCode . ' but none was thrown.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            self::assertSame($expectedCode, $e->getStatusCode(), 'Unexpected status code');
            if ($expectedMessage !== null) {
                self::assertStringContainsString($expectedMessage, $e->getMessage(), 'Unexpected message');
            }
        }
    }

    public function test_reason_normalization(): void
    {
        $policy = new RefundPolicy();

        foreach (RefundPolicy::REASONS as $reason) {
            $this->assertSame($reason, $policy->normalizeReason($reason));
        }
    }

    public function test_invalid_reason_rejected(): void
    {
        $policy = new RefundPolicy();

        $this->assertAborts(422, 'Select a valid refund reason.', function () use ($policy) {
            $policy->normalizeReason('invalid_reason');
        });
    }

    public function test_automatic_deadline_is_14_days_after_delivery(): void
    {
        $policy = new RefundPolicy();

        $delivered = '2026-01-01 10:00:00';
        $deadline = $policy->automaticDeadline($delivered);

        $expected = \Carbon\CarbonImmutable::parse('2026-01-01 10:00:00')->addDays(14);
        $this->assertEquals($expected->toDateTimeString(), $deadline->toDateTimeString());
    }

    public function test_allocate_distributes_total_by_largest_remainder(): void
    {
        $policy = new RefundPolicy();

        $result = $policy->allocate('100', [0 => '100', 1 => '100', 2 => '100']);
        $this->assertSame('34', $result[0]);
        $this->assertSame('33', $result[1]);
        $this->assertSame('33', $result[2]);

        $result = $policy->allocate('10', [0 => '3', 1 => '2', 2 => '1']);
        $this->assertSame('5', $result[0]);
        $this->assertSame('3', $result[1]);
        $this->assertSame('2', $result[2]);
    }

    public function test_allocate_zero_total_returns_zeros(): void
    {
        $policy = new RefundPolicy();

        $result = $policy->allocate('0', [0 => '100', 1 => '200']);
        $this->assertSame('0', $result[0]);
        $this->assertSame('0', $result[1]);
    }

    public function test_allocate_rejects_negative_total(): void
    {
        $policy = new RefundPolicy();

        $this->assertAborts(409, 'Canonical integer minor units required.', function () use ($policy) {
            $policy->allocate('-1', [0 => '100']);
        });
    }

    public function test_allocate_rejects_negative_weights(): void
    {
        $policy = new RefundPolicy();

        $this->assertAborts(409, 'Canonical integer minor units required.', function () use ($policy) {
            $policy->allocate('100', [0 => '-100']);
        });
    }

    public function test_allocate_rejects_zero_weight_sum(): void
    {
        $policy = new RefundPolicy();

        $this->assertAborts(409, 'Positive allocation requires positive weights.', function () use ($policy) {
            $policy->allocate('100', [0 => '0', 1 => '0']);
        });
    }
}
