<?php

namespace Tests\Isolated;

use App\Services\PayoutSettlement;
use App\Services\SellerPayoutLedger;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;

class SellerPayoutLedgerConservationTest extends TestCase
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

    public function test_present_calculates_eligible_minus_reserved_pending_and_approved(): void
    {
        $ledger = app(SellerPayoutLedger::class);

        // Seller 11: 2 delivered orders = 150.00 earned
        // 1 pending request: 30.00 reserved, 1 approved request: 20.00 reserved
        // eligible = 150 - 30 - 20 = 100.00

        $view = $ledger->present(11);

        $this->assertSame('100.00', $view['eligibleAmount']);
        $this->assertSame(2, count($view['ledger']));
    }

    public function test_present_excludes_rejected_requests_from_reserved(): void
    {
        $ledger = app(SellerPayoutLedger::class);

        // Rejected request should NOT count toward reserved
        $this->table('seller_payout_requests')->insert([
            'seller_id' => 11,
            'amount' => '999.00',
            'status' => 'rejected',
            'history' => json_encode([['status' => 'rejected', 'at' => now()->toDateTimeString()]]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $view = $ledger->present(11);

        $this->assertSame('100.00', $view['eligibleAmount'], 'Rejected requests do not reduce eligible amount');
    }

    public function test_earning_lines_exclude_unpaid_delivered_orders(): void
    {
        $ledger = app(SellerPayoutLedger::class);

        // Seller 11: paid delivered orders 100.00 + 50.00 = 150.00 earned.
        // Delivered but unpaid order 999.00 must be excluded.
        // eligible = 150.00 - 30.00 (pending) - 20.00 (approved) = 100.00
        $view = $ledger->present(11);

        $this->assertSame('100.00', $view['eligibleAmount'], 'Unpaid delivered orders must not inflate eligible payout');
        $this->assertSame(2, count($view['ledger']), 'Only paid delivered orders appear in ledger');
    }

    public function test_request_creates_pending_payout_with_exact_amount(): void
    {
        // Seller 33: clean seller with earned orders, no existing requests
        $ledger = app(SellerPayoutLedger::class);

        $requestId = $ledger->request(33, '75.00');

        $row = $this->table('seller_payout_requests')->where('id', $requestId)->first();
        $this->assertNotNull($row);
        $this->assertSame(33, (int) $row->seller_id);
        $this->assertSame('75.00', number_format((float) $row->amount, 2, '.', ''));
        $this->assertSame('pending', $row->status);
    }

    public function test_request_rejects_when_already_open(): void
    {
        $ledger = app(SellerPayoutLedger::class);

        $ledger->request(33, '50.00');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('A payout request is already open.');

        $ledger->request(33, '25.00');
    }

    public function test_request_rejects_when_no_eligible_amount(): void
    {
        // Seller 22: no earned orders, no eligible amount
        $ledger = app(SellerPayoutLedger::class);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('There is no eligible payout amount.');

        $ledger->request(22, '10.00');
    }

    public function test_transition_pending_to_approved(): void
    {
        $ledger = app(SellerPayoutLedger::class);
        $requestId = $ledger->request(33, '50.00');

        $ledger->transition($requestId, 'approved');

        $row = $this->table('seller_payout_requests')->where('id', $requestId)->first();
        $this->assertSame('approved', $row->status);
    }

    public function test_transition_pending_to_rejected(): void
    {
        $ledger = app(SellerPayoutLedger::class);
        $requestId = $ledger->request(33, '50.00');

        $ledger->transition($requestId, 'rejected');

        $row = $this->table('seller_payout_requests')->where('id', $requestId)->first();
        $this->assertSame('rejected', $row->status);
    }

    public function test_transition_approved_to_paid_debits_wallet_exactly_once(): void
    {
        $ledger = app(SellerPayoutLedger::class);

        $requestId = $ledger->request(33, '100.00');
        $ledger->transition($requestId, 'approved');
        $ledger->transition($requestId, 'paid');

        $row = $this->table('seller_payout_requests')->where('id', $requestId)->first();
        $this->assertSame('paid', $row->status);

        // Wallet debited exactly 100.00
        $wallet = $this->table('wallets')->where('user_id', 33)->first();
        $this->assertSame('100.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet debited by payout amount');

        // Settlement entry created exactly once
        $entry = $this->table('settlement_entries')->where('reference', 'seller_payout:'.$requestId)->first();
        $this->assertNotNull($entry);
        $this->assertSame('debit', $entry->entry_type);
        $this->assertSame('100.00', number_format((float) $entry->amount, 2, '.', ''));
    }

    public function test_transition_rejects_already_paid(): void
    {
        $ledger = app(SellerPayoutLedger::class);
        $requestId = $ledger->request(33, '50.00');
        $ledger->transition($requestId, 'approved');
        $ledger->transition($requestId, 'paid');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('This payout is already paid.');

        $ledger->transition($requestId, 'paid');
    }

    public function test_transition_rejects_invalid_state_change(): void
    {
        $ledger = app(SellerPayoutLedger::class);
        $requestId = $ledger->request(33, '50.00');

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('That payout status change is not allowed.');

        $ledger->transition($requestId, 'paid'); // pending → paid is not allowed
    }

    public function test_transition_rejects_nonexistent_request(): void
    {
        $ledger = app(SellerPayoutLedger::class);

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
            $table->string('payment_status')->default('unpaid');
            $table->timestamps();
        });
        Schema::create('order_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('seller_id');
            $table->string('delivery_status');
            $table->decimal('seller_profit_amount', 12, 2);
            $table->timestamps();
        });
        Schema::create('seller_payout_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('seller_id')->index();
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
            ['id' => 11, 'name' => 'Seller With Reservations', 'user_type' => 'seller', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 22, 'name' => 'No Earnings Seller', 'user_type' => 'seller', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 33, 'name' => 'Clean Seller', 'user_type' => 'seller', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->table('wallets')->insert([
            ['id' => 1001, 'user_id' => 33, 'amount' => '200.00', 'approval' => 1, 'offline_payment' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->table('orders')->insert([
            ['id' => 1001, 'code' => 'ORD-EARN-1', 'payment_status' => 'paid', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 1002, 'code' => 'ORD-EARN-2', 'payment_status' => 'paid', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 1003, 'code' => 'ORD-EARN-3', 'payment_status' => 'paid', 'created_at' => $now, 'updated_at' => $now],
            // Unpaid delivered order must NOT count toward eligible earnings
            ['id' => 1004, 'code' => 'ORD-UNPAID', 'payment_status' => 'unpaid', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Seller 11: 2 delivered orders = 150.00 earned
        $this->table('order_details')->insert([
            ['id' => 2001, 'order_id' => 1001, 'seller_id' => 11, 'delivery_status' => 'delivered', 'seller_profit_amount' => '100.00', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2002, 'order_id' => 1002, 'seller_id' => 11, 'delivery_status' => 'delivered', 'seller_profit_amount' => '50.00', 'created_at' => $now, 'updated_at' => $now],
            // Non-delivered order should not count
            ['id' => 2003, 'order_id' => 1001, 'seller_id' => 11, 'delivery_status' => 'pending', 'seller_profit_amount' => '999.00', 'created_at' => $now, 'updated_at' => $now],
            // Delivered but UNPAID order should not count toward eligible earnings
            ['id' => 2005, 'order_id' => 1004, 'seller_id' => 11, 'delivery_status' => 'delivered', 'seller_profit_amount' => '999.00', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Seller 33: 1 delivered order = 100.00 earned
        $this->table('order_details')->insert([
            ['id' => 2004, 'order_id' => 1003, 'seller_id' => 33, 'delivery_status' => 'delivered', 'seller_profit_amount' => '100.00', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Seller 11: pending request: 30.00 reserved, approved request: 20.00 reserved
        $this->table('seller_payout_requests')->insert([
            'id' => 3001,
            'seller_id' => 11,
            'amount' => '30.00',
            'status' => 'pending',
            'history' => json_encode([['status' => 'pending', 'at' => $now->toDateTimeString()]]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->table('seller_payout_requests')->insert([
            'id' => 3002,
            'seller_id' => 11,
            'amount' => '20.00',
            'status' => 'approved',
            'history' => json_encode([['status' => 'pending', 'at' => $now->toDateTimeString()], ['status' => 'approved', 'at' => $now->toDateTimeString()]]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
