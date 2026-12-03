<?php

namespace Tests\Isolated;

use App\Models\SellerWithdrawRequest;
use App\Models\User;
use App\Services\SellerWithdrawRequestService;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

class SellerWithdrawRequestTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private SellerWithdrawRequestService $service;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        Cache::put('business_settings', new Collection([(object) ['type' => 'minimum_seller_amount_withdraw', 'value' => '10.00']]));

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $validator = new ValidationFactory($translator, $this->app);
        $this->app->instance('validator', $validator);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, $validator);

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name')->default('Seller');
            $table->string('user_type')->default('seller');
            $table->timestamps();
        });
        $schema->create('shops', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('user_id')->unique();
            $table->decimal('admin_to_pay', 19, 2)->default(0);
            $table->timestamps();
        });
        $schema->create('seller_withdraw_requests', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('user_id');
            $table->decimal('amount', 19, 2);
            $table->text('message')->nullable();
            $table->string('status')->default('0');
            $table->string('viewed')->default('0');
            $table->timestamps();
        });

        $this->db->getConnection()->table('users')->insert(['id' => 4, 'name' => 'Seller A', 'user_type' => 'seller']);
        $this->db->getConnection()->table('shops')->insert(['id' => 7, 'user_id' => 4, 'admin_to_pay' => '100.00']);
        $this->service = new SellerWithdrawRequestService();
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
    }

    public function testPendingRequestsReduceAvailableAmountAcrossTheSharedWebAndApiService(): void
    {
        $seller = User::query()->findOrFail(4);
        $request = $this->service->create($seller, ['amount' => '60.00', 'message' => 'First request']);

        self::assertSame('0', (string) $request->status);
        self::assertSame('40.00', $this->service->availableAmount(4));

        try {
            $this->service->create($seller, ['amount' => '40.01']);
            self::fail('Pending requests must reduce available seller payout funds.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('amount', $exception->errors());
        }

        self::assertSame(1, SellerWithdrawRequest::query()->count());
        $request->status = '2';
        $request->save();
        self::assertSame('100.00', $this->service->availableAmount(4));
    }

    public function testAmountMustBePositiveAtMostTwoDecimalsAndMeetConfiguredMinimum(): void
    {
        $seller = User::query()->findOrFail(4);
        foreach (['0', '-1.00', '9.99', '10.001', '1e2', 'abc'] as $amount) {
            try {
                $this->service->create($seller, ['amount' => $amount]);
                self::fail('Invalid seller payout amount accepted: '.$amount);
            } catch (ValidationException) {
                self::assertSame(0, SellerWithdrawRequest::query()->count());
            }
        }

        $created = $this->service->create($seller, ['amount' => '10.00']);
        self::assertSame('10.00', number_format((float) $created->amount, 2, '.', ''));
    }
}
