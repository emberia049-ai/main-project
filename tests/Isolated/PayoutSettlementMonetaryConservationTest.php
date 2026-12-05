<?php

namespace Tests\Isolated;

use App\Services\PayoutSettlement;
use App\Models\User;
use App\Models\Wallet;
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

class PayoutSettlementMonetaryConservationTest extends TestCase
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

    public function test_debit_paid_payout_debits_wallet_exactly_once(): void
    {
        $settlement = app(PayoutSettlement::class);

        $settlement->debitPaidPayout('seller_payout', 101, 22, '50.00', 11);

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        $this->assertNotNull($wallet);
        $this->assertSame('50.00', number_format((float) $wallet->amount, 2, '.', ''));

        $tx = $this->table('wallet_transactions')->where('source', 'seller_payout:101')->first();
        $this->assertNotNull($tx);
        $this->assertSame('debit', $tx->type);
        $this->assertSame('50.00', number_format((float) $tx->amount, 2, '.', ''));

        $entry = $this->table('settlement_entries')->where('reference', 'seller_payout:101')->first();
        $this->assertNotNull($entry);
        $this->assertSame('debit', $entry->entry_type);
        $this->assertSame('50.00', number_format((float) $entry->amount, 2, '.', ''));
    }

    public function test_debit_paid_payout_is_idempotent_by_reference(): void
    {
        $settlement = app(PayoutSettlement::class);

        $settlement->debitPaidPayout('seller_payout', 101, 22, '50.00', 11);
        $settlement->debitPaidPayout('seller_payout', 101, 22, '50.00', 11);
        $settlement->debitPaidPayout('seller_payout', 101, 22, '50.00', 11);

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        $this->assertSame('50.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet debited exactly once');

        $txCount = $this->table('wallet_transactions')->where('source', 'seller_payout:101')->count();
        $this->assertSame(1, $txCount, 'Exactly one wallet transaction');

        $entryCount = $this->table('settlement_entries')->where('reference', 'seller_payout:101')->count();
        $this->assertSame(1, $entryCount, 'Exactly one settlement entry');
    }

    public function test_ensure_wallet_can_cover_paid_payout_rejects_insufficient_balance(): void
    {
        $settlement = app(PayoutSettlement::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('The wallet balance is not enough for this payout.');

        $settlement->ensureWalletCanCoverPaidPayout(22, '200.00');
    }

    public function test_ensure_wallet_can_cover_paid_payout_rejects_nonexistent_user(): void
    {
        $settlement = app(PayoutSettlement::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('The payout beneficiary no longer exists.');

        $settlement->ensureWalletCanCoverPaidPayout(9999, '10.00');
    }

    public function test_ensure_wallet_can_cover_paid_payout_rejects_non_positive_amount(): void
    {
        $settlement = app(PayoutSettlement::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('A paid payout must have a positive amount.');

        $settlement->ensureWalletCanCoverPaidPayout(22, '0.00');
    }

    public function test_debit_paid_payout_rejects_insufficient_balance_atomic(): void
    {
        $settlement = app(PayoutSettlement::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('The wallet balance is not enough for this payout.');

        $settlement->debitPaidPayout('seller_payout', 102, 22, '200.00', 11);

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        $this->assertSame('100.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet unchanged on failed debit');

        $txCount = $this->table('wallet_transactions')->where('source', 'seller_payout:102')->count();
        $this->assertSame(0, $txCount, 'No wallet transaction on failed debit');

        $entryCount = $this->table('settlement_entries')->where('reference', 'seller_payout:102')->count();
        $this->assertSame(0, $entryCount, 'No settlement entry on failed debit');
    }

    public function test_multiple_payouts_debit_wallet_cumulatively(): void
    {
        $settlement = app(PayoutSettlement::class);

        $settlement->debitPaidPayout('seller_payout', 201, 22, '30.00', 11);
        $settlement->debitPaidPayout('courier_payout', 301, 22, '20.00', 11);

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        $this->assertSame('50.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet debited cumulatively');

        $this->assertSame(1, $this->table('settlement_entries')->where('reference', 'seller_payout:201')->count());
        $this->assertSame(1, $this->table('settlement_entries')->where('reference', 'courier_payout:301')->count());
    }

    public function test_rapid_sequential_debits_never_overdraw_wallet(): void
    {
        $settlement = app(PayoutSettlement::class);

        // Wallet 22 seeded with 100.00
        $settlement->debitPaidPayout('seller_payout', 401, 22, '60.00', 11);

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        $this->assertSame('40.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet debited by first payout');

        // Second payout of 50.00 exceeds remaining 40.00 balance -> must be rejected atomically
        try {
            $settlement->debitPaidPayout('seller_payout', 402, 22, '50.00', 11);
            self::fail('Overdraw debit was accepted.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }

        $wallet = $this->table('wallets')->where('user_id', 22)->first();
        $this->assertSame('40.00', number_format((float) $wallet->amount, 2, '.', ''), 'Wallet unchanged after rejected overdraw');
        $this->assertSame(1, $this->table('wallet_transactions')->where('source', 'seller_payout:401')->count(), 'Only first payout recorded');
        $this->assertSame(0, $this->table('wallet_transactions')->where('source', 'seller_payout:402')->count(), 'Rejected payout recorded nothing');
    }

    private function schema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name')->default('');
            $table->string('user_type')->default('customer');
            $table->timestamps();
        });
        Schema::create('wallets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('amount', 14, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->text('payment_details')->nullable();
            $table->string('source')->nullable();
            $table->string('description')->nullable();
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->boolean('offline_payment')->default(0);
            $table->boolean('approval')->default(1);
            $table->timestamps();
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
    }

    private function seed(): void
    {
        $now = now();

        $this->table('users')->insert([
            ['id' => 22, 'name' => 'Payout Beneficiary', 'user_type' => 'seller', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'name' => 'Admin Actor', 'user_type' => 'admin', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->table('wallets')->insert([
            ['id' => 201, 'user_id' => 22, 'amount' => '100.00', 'payment_method' => 'bank', 'approval' => 1, 'offline_payment' => 0, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }
}
