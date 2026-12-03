<?php

namespace Tests\Isolated;

use App\Services\CourierPayoutLedger;
use App\Services\PayoutSettlement;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Cache\ArrayStore;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;

class CourierPayoutLedgerConservationTest extends TestCase
{
    private Application $app;
    private Capsule $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        Facade::setFacadeApplication($this->app);
        Model::setConnectionResolver($this->db->getDatabaseManager());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));

        $this->app->instance('auth', new class {
            public function id(): ?int { return 11; }
            public function user(): ?object { return null; }
            public function check(): bool { return true; }
            public function guest(): bool { return false; }
        });

        // Cache business settings with delivery_boy_commission
        $cache = new CacheRepository(new ArrayStore());
        $cache->put('business_settings', new Collection([
            (object) ['type' => 'delivery_boy_commission', 'value' => '25.00'],
        ]));
        $this->app->instance('cache', $cache);
        \Illuminate\Support\Facades\Cache::swap($cache);

        $this->schema();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_present_calculates_eligible_from_commission_count(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        // Courier 11: 2 delivered orders × 25.00 commission = 50.00 earned
        // No requests: eligible = 50.00 - 0 = 50.00

        $view = $ledger->present(11);

        $this->assertSame('Courier commission 25.00', $view['commission']);
        $this->assertSame('50.00', $view['eligibleAmount']);
        $this->assertSame(2, count($view['ledger']));
    }

    public function test_present_subtracts_reserved_pending_and_approved(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        // Courier 11: 2 delivered × 25.00 = 50.00 earned
        // 1 pending request: 10.00 reserved
        // 1 approved request: 15.00 reserved
        // eligible = 50 - 10 - 15 = 25.00

        $this->table('courier_payout_requests')->insert([
            'delivery_boy_id' => 11,
            'amount' => '10.00',
            'status' => 'pending',
            'history' => json_encode([['status' => 'pending', 'at' => now()->toDateTimeString()]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->table('courier_payout_requests')->insert([
            'delivery_boy_id' => 11,
            'amount' => '15.00',
            'status' => 'approved',
            'history' => json_encode([['status' => 'pending', 'at' => now()->toDateTimeString()], ['status' => 'approved', 'at' => now()->toDateTimeString()]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $view = $ledger->present(11);

        $this->assertSame('25.00', $view['eligibleAmount']);
    }

    public function test_present_excludes_rejected_from_reserved(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        // Rejected request should NOT count toward reserved
        $this->table('courier_payout_requests')->insert([
            'delivery_boy_id' => 11,
            'amount' => '999.00',
            'status' => 'rejected',
            'history' => json_encode([['status' => 'rejected', 'at' => now()->toDateTimeString()]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $view = $ledger->present(11);

        $this->assertSame('50.00', $view['eligibleAmount'], 'Rejected requests do not reduce eligible amount');
    }

    public function test_request_creates_pending_payout_with_exact_amount(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        $requestId = $ledger->request(11, '30.00');

        $row = $this->table('courier_payout_requests')->where('id', $requestId)->first();
        $this->assertNotNull($row);
        $this->assertSame(11, (int) $row->delivery_boy_id);
        $this->assertSame('30.00', number_format((float) $row->amount, 2, '.', ''));
        $this->assertSame('pending', $row->status);
    }

    public function test_request_rejects_when_already_open(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        $ledger->request(11, '20.00');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('A payout request is already open.');

        $ledger->request(11, '10.00');
    }

    public function test_request_rejects_when_no_eligible_amount(): void
    {
        // Courier 22: no delivered orders, no eligible amount
        $ledger = app(CourierPayoutLedger::class);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('There is no eligible payout amount.');

        $ledger->request(22, '10.00');
    }

    public function test_transition_pending_to_approved(): void
    {
        $ledger = app(CourierPayoutLedger::class);
        $requestId = $ledger->request(11, '20.00');

        $ledger->transition($requestId, 'approved');

        $row = $this->table('courier_payout_requests')->where('id', $requestId)->first();
        $this->assertSame('approved', $row->status);
    }

    public function test_transition_pending_to_rejected(): void
    {
        $ledger = app(CourierPayoutLedger::class);
        $requestId = $ledger->request(11, '20.00');

        $ledger->transition($requestId, 'rejected');

        $row = $this->table('courier_payout_requests')->where('id', $requestId)->first();
        $this->assertSame('rejected', $row->status);
    }

    public function test_transition_approved_to_paid_debits_wallet_exactly_once(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        $requestId = $ledger->request(11, '50.00');
        $ledger->transition($requestId, 'approved');
        $ledger->transition($requestId, 'paid');

        $row = $this->table('courier_payout_requests')->where('id', $requestId)->first();
        $this->assertSame('paid', $row->status);

        // Wallet debited exactly 50.00
        $wallet = $this->table('wallets')->where('user_id', 11)->first();
        $this->assertSame('150.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet debited by payout amount');

        // Settlement entry created exactly once
        $entry = $this->table('settlement_entries')->where('reference', 'courier_payout:'.$requestId)->first();
        $this->assertNotNull($entry);
        $this->assertSame('debit', $entry->entry_type);
        $this->assertSame('50.00', number_format((float) $entry->amount, 2, '.', ''));
    }

    public function test_transition_rejects_already_paid(): void
    {
        $ledger = app(CourierPayoutLedger::class);
        $requestId = $ledger->request(11, '20.00');
        $ledger->transition($requestId, 'approved');
        $ledger->transition($requestId, 'paid');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This payout is already paid.');

        $ledger->transition($requestId, 'paid');
    }

    public function test_transition_rejects_invalid_state_change(): void
    {
        $ledger = app(CourierPayoutLedger::class);
        $requestId = $ledger->request(11, '20.00');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('That payout status change is not allowed.');

        $ledger->transition($requestId, 'paid'); // pending → paid is not allowed
    }

    public function test_transition_rejects_nonexistent_request(): void
    {
        $ledger = app(CourierPayoutLedger::class);

        try {
            $ledger->transition(99999, 'approved');
            self::fail('Expected 404 for nonexistent request.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            self::assertSame(404, $e->getStatusCode());
        }
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->default('');
            $table->string('user_type')->default('customer');
            $table->timestamps();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code');
            $table->unsignedBigInteger('assign_delivery_boy')->nullable();
            $table->string('delivery_status');
            $table->timestamps();
        });
        Schema::create('courier_payout_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('delivery_boy_id')->index();
            $table->decimal('amount', 12, 2);
            $table->string('status', 24);
            $table->text('history');
            $table->timestamps();
        });
        Schema::create('settlement_entries', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('reference', 80)->unique();
            $table->string('kind', 32);
            $table->unsignedBigInteger('payout_request_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->unsignedBigInteger('wallet_transaction_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('entry_type', 16);
            $table->timestamps();
            $table->index(['kind', 'payout_request_id']);
            $table->index('user_id');
            $table->index('wallet_id');
        });
        Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('type')->default('credit');
            $table->string('source')->nullable();
            $table->unsignedBigInteger('source_user_id')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->timestamps();
        });
        Schema::create('wallets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('amount', 14, 2)->default(0);
            $table->boolean('approval')->default(1);
            $table->boolean('offline_payment')->default(0);
            $table->timestamps();
        });
    }

    private function seed(): void
    {
        $now = now();

        $this->table('users')->insert([
            ['id' => 11, 'name' => 'Courier With Earnings', 'user_type' => 'delivery_boy', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 22, 'name' => 'No Earnings Courier', 'user_type' => 'delivery_boy', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Courier 11: 2 delivered orders × 25.00 commission = 50.00 earned
        $this->table('orders')->insert([
            ['id' => 1001, 'code' => 'ORD-DELIV-1', 'assign_delivery_boy' => 11, 'delivery_status' => 'delivered', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 1002, 'code' => 'ORD-DELIV-2', 'assign_delivery_boy' => 11, 'delivery_status' => 'delivered', 'created_at' => $now, 'updated_at' => $now],
            // Non-delivered order should not count
            ['id' => 1003, 'code' => 'ORD-DELIV-3', 'assign_delivery_boy' => 11, 'delivery_status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Courier 11: wallet with 200.00 balance
        $this->table('wallets')->insert([
            ['id' => 1001, 'user_id' => 11, 'amount' => '200.00', 'approval' => 1, 'offline_payment' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
