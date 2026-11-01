<?php

namespace Tests\Isolated;

use App\Models\RefundEntitlement;
use App\Models\RefundOperation;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\RefundAllowance;
use App\Services\RefundIntake;
use App\Services\SellerRefundReview;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundAllowanceTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private RefundAllowance $allowance;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app); $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en'), $this->app));
        $s = $this->db->getConnection()->getSchemaBuilder();
        $s->create('orders', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('user_id'); });
        $s->create('order_details', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('order_id'); $t->integer('seller_id'); $t->string('price'); $t->string('tax'); });
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php')->up();
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_25_140000_create_refund_allowance_ledger.php')->up();
        $this->table('orders')->insert([['id' => 1001, 'user_id' => 11], ['id' => 2001, 'user_id' => 22]]);
        foreach ([[5001, 1001, 33], [5002, 1001, 44], [6001, 2001, 33]] as [$id, $order, $seller]) {
            $this->table('order_details')->insert(['id' => $id, 'order_id' => $order, 'seller_id' => $seller, 'price' => '100.10', 'tax' => '0.20']);
            $this->table('refund_entitlements')->insert(['order_detail_id' => $id, 'order_id' => $order, 'user_id' => $order === 1001 ? 11 : 22, 'seller_id' => $seller,
                'currency' => 'PKR', 'currency_exponent' => 2, 'net_minor' => 1000, 'payment_reference' => 'verified-payment-'.$order,
                'allocation_reference' => 'approved-net-'.$id, 'policy_reference' => 'fixture-policy', 'eligibility_reference' => 'fixture-reviewed-case-'.$id,
                'verified_at' => now(), 'eligible_until' => now()->addDays(1)]);
        }
        $this->allowance = new RefundAllowance();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher(); $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances(); Facade::setFacadeApplication(null); $this->app->flush(); Application::setInstance(null);
    }

    public function testSavedNetRatherThanLegacyGrossCapsActualClaimReservation(): void
    {
        $this->allowance->reserve(5001, 'chargeback-first', 'chargeback', '300');
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Review')['claim'];
        self::assertSame('700', RefundOperation::where('refund_request_id', $claim->id)->firstOrFail()->amount_minor);
        self::assertSame(['state' => 'reserved', 'amount_minor' => '700', 'currency' => 'PKR', 'currency_exponent' => 2], $this->allowance->summary($claim));
        self::assertEquals('100.30', $claim->refund_amount); // Gross legacy review field cannot enlarge the monetary ledger.
        self::assertFalse((new RefundIntake())->submit($this->user(11), 5001, 'Retry')['created']);
        self::assertSame(2, $this->table('refund_operations')->count());
        $this->denied(fn () => $this->allowance->reserve(5001, 'extra', 'refund', '1'));
    }

    public static function invalidAmounts(): array { return [['0'], ['-1'], ['1.1'], ['01'], ['1e2'], ['9999999999999999999'], ['']]; }
    /** @dataProvider invalidAmounts */
    public function testCanonicalIntegerMoneyRequired(string $amount): void
    {
        $this->denied(fn () => $this->allowance->reserve(5001, 'bad', 'refund', $amount));
        self::assertSame(0, $this->table('refund_operations')->count());
    }

    public function testPendingConfirmedAndUnknownOperationsAllConsumeAllowance(): void
    {
        $this->allowance->reserve(5001, 'a', 'refund', '700');
        $this->denied(fn () => $this->allowance->reserve(5001, 'b', 'chargeback', '301'));
        $this->allowance->reserve(5001, 'b', 'chargeback', '300');
        foreach (['funding_pending', 'funded', 'submitted', 'outcome_unknown', 'confirmed'] as $state) {
            // Seed each trusted state to independently exercise the conservation calculation.
            $this->table('refund_operations')->where('operation_key', 'a')->update(['state' => $state]);
            $this->denied(fn () => $this->allowance->reserve(5001, 'c', 'refund', '1'));
        }
        self::assertSame(2, $this->table('refund_operations')->count());
    }

    public function testOperationReplayIsIdempotentAndConflictingReuseDenied(): void
    {
        $first = $this->allowance->reserve(5001, 'same', 'refund', '500');
        self::assertSame($first->id, $this->allowance->reserve(5001, 'same', 'refund', '500')->id);
        $this->denied(fn () => $this->allowance->reserve(5001, 'same', 'refund', '501'));
        $this->denied(fn () => $this->allowance->reserve(5001, 'same', 'chargeback', '500'));
        $this->denied(fn () => $this->allowance->reserve(5002, 'same', 'refund', '500'));
        self::assertSame(1, $this->table('refund_operations')->count());
    }

    public function testMissingOrExpiredEntitlementKeepsCaseOpenWithoutInventingAllowance(): void
    {
        $this->table('refund_entitlements')->where('order_detail_id', 5001)->delete();
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Open review')['claim'];
        self::assertSame(['state' => 'review_required'], $this->allowance->summary($claim));
        $this->denied(fn () => $this->allowance->reserve(5001, 'missing', 'refund', '1'));
        $this->table('refund_entitlements')->where('order_detail_id', 5002)->update(['eligible_until' => now()->subDay()]);
        $claim = (new RefundIntake())->submit($this->user(11), 5002, 'Warranty review')['claim'];
        self::assertSame(['state' => 'review_required'], $this->allowance->summary($claim));
        self::assertSame(2, $this->table('refund_requests')->count());
        self::assertSame(0, $this->table('refund_operations')->count());
        // Untracked review history requires reconciliation. An otherwise reconciled expired line can still account for external disputes.
        $this->denied(fn () => $this->allowance->reserve(5002, 'unreconciled-dispute', 'chargeback', '100'));
        $this->table('refund_entitlements')->where('order_detail_id', 6001)->update(['eligible_until' => now()->subDay()]);
        self::assertSame('100', $this->allowance->reserve(6001, 'external-dispute', 'chargeback', '100')->amount_minor);
    }

    public function testFullyConsumedAllowanceKeepsBuyerReviewCaseOpen(): void
    {
        $this->allowance->reserve(5001, 'full-dispute', 'chargeback', '1000');
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Reconcile dispute')['claim'];
        self::assertSame(['state' => 'review_required'], $this->allowance->summary($claim));
        self::assertSame(1, $this->table('refund_operations')->count());
    }

    public static function corruptSnapshots(): array { return [['seller_id', 44], ['user_id', 22], ['order_id', 2001], ['policy_reference', ''], ['payment_reference', ''], ['allocation_reference', ''], ['eligibility_reference', ''], ['net_minor', 0], ['currency_exponent', 9], ['currency', 'bad']]; }
    /** @dataProvider corruptSnapshots */
    public function testInvalidSnapshotsCannotCreateMonetaryOperations(string $field, $value): void
    {
        $this->table('refund_entitlements')->where('order_detail_id', 5001)->update([$field => $value]);
        $this->denied(fn () => (new RefundIntake())->submit($this->user(11), 5001, 'Review'));
        self::assertSame(0, $this->table('refund_operations')->count()); self::assertSame(0, $this->table('refund_requests')->count());
    }

    public function testFundingOwnerAndActualSellerFundsAreRequiredAndUnknownResultCannotResubmit(): void
    {
        $operation = $this->allowance->reserve(5001, 'a', 'refund', '700');
        $this->denied(fn () => $this->transition('funding_pending', 'approve-no-owner'), 422);
        $approved = $this->transition('funding_pending', 'approval', 'decision:fixture', 'finance:fixture');
        self::assertSame('funding_pending', $approved->state); self::assertSame('finance:fixture', $approved->owner_reference);
        $this->denied(fn () => $this->transition('submitted', 'skip-funding'));
        $this->denied(fn () => $this->transition('funded', 'no-funds'));
        $this->funding($operation, 44);
        $this->denied(fn () => $this->transition('funded', 'wrong-seller', 'funds:a'));
        $this->table('refund_funding_evidence')->update(['seller_id' => 33, 'amount_minor' => 701]);
        $this->denied(fn () => $this->transition('funded', 'wrong-amount', 'funds:a'));
        $this->table('refund_funding_evidence')->update(['amount_minor' => 700, 'currency' => 'USD']);
        $this->denied(fn () => $this->transition('funded', 'wrong-currency', 'funds:a'));
        $this->table('refund_funding_evidence')->update(['currency' => 'PKR']);
        $this->transition('funded', 'funded', 'funds:a');
        $this->denied(fn () => $this->transition('submitted', 'missing-attempt', 'original-attempt:a'));
        $this->submission($operation);
        $this->transition('submitted', 'submitted', 'original-attempt:a');
        $this->transition('outcome_unknown', 'timeout', 'timeout:a');
        $this->denied(fn () => $this->transition('submitted', 'retry-new-transfer'));
        $this->denied(fn () => $this->transition('confirmed', 'client-claims-success', 'body:success'));
        $this->denied(fn () => $this->transition('released', 'client-claims-failed', 'body:failed'));
        $this->execution($operation, 'confirmed');
        $this->table('refund_execution_evidence')->update(['provider_operation_reference' => 'another-transfer']);
        $this->denied(fn () => $this->transition('confirmed', 'wrong-transfer', 'provider-evidence:a'));
        $this->table('refund_execution_evidence')->update(['provider_operation_reference' => 'fixture-attempt']);
        self::assertSame('confirmed', $this->transition('confirmed', 'provider-confirmed', 'provider-evidence:a')->state);
        self::assertSame('confirmed', $this->transition('confirmed', 'provider-confirmed', 'provider-evidence:a')->state);
        $this->denied(fn () => $this->transition('released', 'release-after-confirmed'));
        $this->denied(fn () => $this->allowance->reserve(5001, 'overlap', 'chargeback', '301'));
    }

    public function testDefinitiveFailureReleasesOnceAndOldKeyCannotCreateAnotherTransfer(): void
    {
        $operation = $this->allowance->reserve(5001, 'a', 'refund', '1000');
        $this->transition('funding_pending', 'approved', 'decision:a', 'finance:a'); $this->funding($operation, 33);
        $this->transition('funded', 'funded', 'funds:a'); $this->submission($operation); $this->transition('submitted', 'submit', 'original-attempt:a');
        $this->execution($operation, 'failed');
        $this->transition('released', 'failed', 'provider-evidence:a');
        self::assertSame('released', $this->allowance->reserve(5001, 'a', 'refund', '1000')->state);
        self::assertSame('1000', $this->allowance->reserve(5001, 'new-approved-operation', 'refund', '1000')->amount_minor);
        self::assertSame(2, $this->table('refund_operations')->count());
    }

    public function testOperationAndEventRollbackTogether(): void
    {
        $this->db->getConnection()->statement("CREATE TRIGGER fail_event BEFORE INSERT ON refund_operation_events BEGIN SELECT RAISE(ABORT, 'event fixture failure'); END");
        try { (new RefundIntake())->submit($this->user(11), 5001, 'Review'); self::fail('Event failure ignored'); }
        catch (\Illuminate\Database\QueryException $e) { self::assertStringContainsString('event fixture failure', $e->getMessage()); }
        foreach (['refund_requests', 'refund_operations', 'refund_operation_events'] as $table) { self::assertSame(0, $this->table($table)->count()); }
    }

    public function testUntrackedHistoricalClaimsBlockNewSpendingAndAreNotSilentlyImported(): void
    {
        $this->table('refund_requests')->insert(['user_id'=>11, 'order_id'=>1001, 'order_detail_id'=>5001, 'seller_id'=>33, 'reason'=>'Legacy paid case', 'refund_amount'=>10, 'refund_status'=>1]);
        $claim = RefundRequest::firstOrFail();
        self::assertNull($this->allowance->reserveClaim($claim));
        $this->denied(fn () => $this->allowance->reserve(5001, 'new-spending', 'refund', '1000'));
        self::assertSame(0, $this->table('refund_operations')->count());
        self::assertSame(1, (int) $claim->fresh()->refund_status);
    }

    public function testExternalChargebackConfirmationConsumesAllowanceWithoutInventingPlatformTransfer(): void
    {
        $operation = $this->allowance->reserve(5001, 'a', 'chargeback', '700');
        $this->execution($operation, 'confirmed');
        self::assertSame('confirmed', $this->transition('confirmed', 'dispute-confirmed', 'provider-evidence:a')->state);
        self::assertSame(0, $this->table('refund_submission_evidence')->count());
        $this->denied(fn () => $this->allowance->reserve(5001, 'overlap', 'refund', '301'));
    }

    public function testSavedSnapshotCannotBeUpdatedThroughModel(): void
    {
        $snapshot = RefundEntitlement::firstOrFail(); $snapshot->net_minor = '9999';
        $this->expectException(\LogicException::class); $snapshot->save();
    }

    public function testLargeAndSubunitAmountsRemainExact(): void
    {
        $this->table('refund_entitlements')->where('order_detail_id', 5001)->update(['net_minor' => '999999999999999999']);
        self::assertSame('999999999999999998', $this->allowance->reserve(5001, 'large', 'refund', '999999999999999998')->amount_minor);
        self::assertSame('1', $this->allowance->reserve(5001, 'subunit', 'chargeback', '1')->amount_minor);
        $this->denied(fn () => $this->allowance->reserve(5001, 'one-too-many', 'refund', '1'));
    }

    public function testConflictingProviderOutcomesRemainUnresolved(): void
    {
        $operation = $this->allowance->reserve(5001, 'a', 'chargeback', '700');
        $this->execution($operation, 'confirmed');
        $row = (array) $this->table('refund_execution_evidence')->first(); unset($row['id']);
        $row['reference'] = 'conflicting-evidence'; $row['outcome'] = 'failed';
        $this->table('refund_execution_evidence')->insert($row);
        $this->denied(fn () => $this->transition('confirmed', 'contradictory-confirmation', 'provider-evidence:a'));
        self::assertSame('reserved', $operation->fresh()->state);
        $this->denied(fn () => $this->allowance->reserve(5001, 'overlap', 'refund', '301'));
    }

    public function testSellerCannotReadOrWriteOtherSellerClaimAndOwnDecisionIsNotFinal(): void
    {
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Buyer reason')['claim'];
        $service = new SellerRefundReview(); $loaded = [];
        RefundRequest::retrieved(function ($row) use (&$loaded) { $loaded[] = $row->id; });
        try { $service->decide($this->user(44, 'seller'), $claim->id, 'reject', 'Injected'); self::fail('Foreign seller accepted'); }
        catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) { self::assertSame([], $loaded); }
        self::assertNull($this->table('refund_requests')->first()->reject_reason);
        $result = $service->decide($this->user(33, 'seller'), $claim->id, 'reject', 'Seller evidence');
        self::assertSame(2, (int) $result->seller_approval); self::assertSame(0, (int) $result->refund_status);
        self::assertSame('reserved', $this->allowance->summary($result)['state']);
        $same = $service->decide($this->user(33, 'seller'), $claim->id, 'reject', 'Overwrite');
        self::assertSame('Seller evidence', $same->reject_reason);
        $this->denied(fn () => $service->decide($this->user(33, 'seller'), $claim->id, 'approve'));
        self::assertSame(0, $service->claims($this->user(44, 'seller'))->count());
    }

    public function testSellerApiForeignRejectionDoesNotWriteReasonBeforeAuthorization(): void
    {
        $claim = (new RefundIntake())->submit($this->user(11), 5001, 'Reason')['claim'];
        $request = \Illuminate\Http\Request::create('/refunds/reject', 'POST', ['refund_id' => $claim->id, 'reject_reason' => 'Injected reason']);
        $request->setUserResolver(fn () => $this->user(44, 'seller')); $this->app->instance('request', $request);
        $controller = new \App\Http\Controllers\Api\V2\Seller\RefundController(); $loaded = [];
        RefundRequest::retrieved(function ($row) use (&$loaded) { $loaded[] = $row->id; });
        foreach (['reject_refund_request', 'request_approval_vendor'] as $method) {
            try { $controller->$method($request); self::fail('Foreign seller API accepted'); }
            catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) { self::assertSame([], $loaded); }
        }
        self::assertNull($this->table('refund_requests')->first()->reject_reason);
        self::assertSame(0, (int) $this->table('refund_requests')->first()->seller_approval);
    }

    public static function invalidSellerActors(): array { return [[null, 'seller', false], [33, 'seller', true], [33, 'customer', false], [33, 'staff', false], [33, 'admin', false]]; }
    /** @dataProvider invalidSellerActors */
    public function testSellerApiRejectsInvalidActorBeforeSql(?int $id, string $role, bool $banned): void
    {
        $request = \Illuminate\Http\Request::create('/refunds/reject', 'POST', ['refund_id' => 1, 'reject_reason' => 'Attack']);
        $user = $id === null ? null : $this->user($id, $role, $banned); $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request); $connection = $this->db->getConnection(); $connection->enableQueryLog(); $connection->flushQueryLog();
        $controller = new \App\Http\Controllers\Api\V2\Seller\RefundController();
        $this->denied(fn () => $controller->reject_refund_request($request), 403);
        $this->denied(fn () => $controller->request_approval_vendor($request), 403);
        $this->denied(fn () => $controller->index(), 403);
        self::assertSame([], $connection->getQueryLog());
    }

    private function funding(RefundOperation $operation, int $seller): void
    {
        $this->table('refund_funding_evidence')->insert(['refund_operation_id' => $operation->id, 'seller_id' => $seller, 'amount_minor' => $operation->amount_minor, 'currency' => 'PKR', 'reference' => 'funds:a', 'verified_at' => now()]);
    }
    private function execution(RefundOperation $operation, string $outcome): void
    {
        $this->table('refund_execution_evidence')->insert(['refund_operation_id' => $operation->id, 'amount_minor' => $operation->amount_minor, 'currency' => 'PKR', 'provider_account_reference' => 'fixture-account', 'provider_operation_reference' => 'fixture-attempt', 'payment_reference' => 'verified-payment-1001', 'outcome' => $outcome, 'reference' => 'provider-evidence:a', 'verified_at' => now()]);
    }
    private function submission(RefundOperation $operation): void
    {
        $this->table('refund_submission_evidence')->insert(['refund_operation_id' => $operation->id, 'amount_minor' => $operation->amount_minor, 'currency' => 'PKR', 'provider_account_reference' => 'fixture-account', 'provider_operation_reference' => 'fixture-attempt', 'payment_reference' => 'verified-payment-1001', 'reference' => 'original-attempt:a', 'authorized_at' => now()]);
    }
    private function transition(string $next, string $event, string $evidence = 'fixture:evidence', ?string $owner = null) { return $this->allowance->transition(5001, 'a', $next, $event, $evidence, $owner); }
    private function user(int $id, string $role = 'customer', bool $banned = false): User { return (new User())->setRawAttributes(['id' => $id, 'user_type' => $role, 'banned' => $banned]); }
    private function table(string $name) { return $this->db->getConnection()->table($name); }
    private function denied(callable $call, int $status = 409): void
    {
        try { $call(); self::fail('Unsafe operation accepted'); } catch (HttpException $e) { self::assertSame($status, $e->getStatusCode()); }
    }
}
