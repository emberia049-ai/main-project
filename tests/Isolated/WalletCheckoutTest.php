<?php

namespace Tests\Isolated;

use App\Http\Controllers\Api\V2\WalletController;
use App\Models\CombinedOrder;
use App\Models\User;
use App\Services\WalletCheckout;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class WalletCheckoutTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private WalletCheckout $checkout;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository());
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('users', function (Blueprint $t) { $t->increments('id'); $t->decimal('balance', 19, 2)->default(0); $t->timestamps(); });
        $schema->create('wallets', function (Blueprint $t) { $t->increments('id'); $t->integer('user_id'); $t->decimal('amount', 19, 2); $t->boolean('offline_payment')->default(0); $t->boolean('approval')->default(1); $t->timestamps(); });
        $schema->create('wallet_transactions', function (Blueprint $t) { $t->increments('id'); $t->integer('wallet_id'); $t->integer('user_id'); $t->integer('order_id'); $t->decimal('amount', 19, 2); $t->string('type'); $t->string('source'); $t->integer('source_user_id'); $t->string('description'); $t->timestamps(); });
        $schema->create('combined_orders', function (Blueprint $t) { $t->increments('id'); $t->integer('user_id'); $t->decimal('grand_total', 19, 2); });
        (require dirname(__DIR__, 2).'/database/migrations/2026_10_27_100000_create_wallet_payment_attempts.php')->up();
        $this->table('wallets')->insert(['id' => 1, 'user_id' => 11, 'amount' => '100.00', 'created_at' => now(), 'updated_at' => now()]);
        $this->table('users')->insert(['id' => 11, 'balance' => '100.00']);
        $this->checkout = new WalletCheckout();
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge(); Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
        $this->app->flush(); Application::setInstance(null);
    }

    public function testSavedOrderTotalIsDebitedExactlyAndReplayDoesNotCreateAnotherOrder(): void
    {
        $created = 0; $finalized = 0;
        $create = function () use (&$created) {
            $created++; $this->table('combined_orders')->insert(['id' => 10, 'user_id' => 11, 'grand_total' => '60.00']);
            return ['result' => true, 'combined_order_id' => 10, 'message' => 'Placed'];
        };
        $finalize = function (CombinedOrder $order) use (&$finalized) { $finalized++; self::assertSame(10, (int) $order->id); };
        $first = $this->checkout->pay($this->actor(11), 'wallet:checkout:0001', '60.00', $create, $finalize);
        self::assertFalse($first['replayed']); self::assertSame(4000, (int) round((float) $this->table('wallets')->value('amount') * 100));
        self::assertSame(6000, (int) round((float) $this->table('wallet_transactions')->value('amount') * 100));
        self::assertSame(1, $this->table('wallet_payment_attempts')->count());
        $second = $this->checkout->pay($this->actor(11), 'wallet:checkout:0001', '60.00', fn () => self::fail('Replay created another order'), fn () => self::fail('Replay finalized twice'));
        self::assertTrue($second['replayed']); self::assertSame($first['response'], $second['response']);
        self::assertSame(1, $created); self::assertSame(1, $finalized); self::assertSame(4000, (int) round((float) $this->table('wallets')->value('amount') * 100));
        try { $this->checkout->pay($this->actor(11), 'wallet:checkout:0001', '99.00', fn () => null, fn () => null); self::fail('Changed replay payload accepted.'); }
        catch (HttpException $e) { self::assertSame(409, $e->getStatusCode()); }
    }

    public function testAlteredAmountAndInsufficientBalanceRollBackTheCreatedOrderAndDebit(): void
    {
        foreach ([['1.00', '60.00', '100.00'], ['50.00', '50.00', '40.00']] as $index => [$clientAmount, $savedTotal, $startingBalance]) {
            $this->table('wallets')->update(['amount' => $startingBalance]);
            $orderId = 20 + $index;
            try {
                $this->checkout->pay($this->actor(11), 'wallet:rollback:000'.$index, $clientAmount,
                    function () use ($orderId, $savedTotal) {
                        $this->table('combined_orders')->insert(['id' => $orderId, 'user_id' => 11, 'grand_total' => $savedTotal]);
                        return ['result' => true, 'combined_order_id' => $orderId, 'message' => 'Placed'];
                    }, fn () => null);
                self::fail('Unsafe wallet payment accepted.');
            } catch (HttpException $e) { self::assertSame(409, $e->getStatusCode()); }
            self::assertNull($this->table('combined_orders')->find($orderId));
            self::assertSame((int) round((float) $startingBalance * 100), (int) round((float) $this->table('wallets')->value('amount') * 100));
        }
        self::assertSame(0, $this->table('wallet_transactions')->count());
        self::assertSame(0, $this->table('wallet_payment_attempts')->count());
    }

    public function testInvalidAmountAndForeignBodyUserAreRejectedBeforeOrderWriter(): void
    {
        foreach (['-1', '0', '1.001', '1e3', 'abc'] as $amount) {
            try { $this->checkout->pay($this->actor(11), 'wallet:invalid:'.md5($amount), $amount, fn () => self::fail('Invalid amount reached order writer'), fn () => null); self::fail('Invalid amount accepted.'); }
            catch (HttpException $e) { self::assertSame(422, $e->getStatusCode()); }
        }
        $fake = new RecordingWalletCheckout();
        $request = Request::create('/api/v2/payments/pay/wallet', 'POST', ['user_id' => 22, 'amount' => '10.00']);
        $request->setUserResolver(fn () => $this->actor(11));
        try { (new WalletController())->processPayment($request, $fake); self::fail('Foreign wallet subject accepted.'); }
        catch (HttpException $e) { self::assertSame(403, $e->getStatusCode()); }
        self::assertFalse($fake->called); self::assertSame(0, $this->table('combined_orders')->count());
    }

    private function actor(int $id): User
    {
        $user = (new User())->setRawAttributes(['id' => $id, 'banned' => false]); $user->exists = true; return $user;
    }
    private function table(string $name) { return $this->db->getConnection()->table($name); }
}

class RecordingWalletCheckout extends WalletCheckout
{
    public bool $called = false;
    public function pay(User $actor, string $idempotencyKey, ?string $clientAmount, callable $createOrder, callable $finalize): array
    {
        $this->called = true;
        return ['response' => [], 'replayed' => false];
    }
}
