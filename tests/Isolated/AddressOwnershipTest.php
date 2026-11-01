<?php

namespace Tests\Isolated;

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Api\V2\AddressController as ApiAddressController;
use App\Models\Address;
use App\Models\User;
use Illuminate\Auth\RequestGuard;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use Laracasts\Flash\FlashNotifier;
use Laracasts\Flash\LaravelSessionStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AddressOwnershipTest extends TestCase
{
    private Application $app;
    private Capsule $database;
    private object $views;
    private array $loadedAddresses = [];
    private Request $request;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->database = new Capsule($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        Cache::swap(new CacheRepository(new ArrayStore()));
        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = ['view' => $view, 'data' => $data];
                return new class { public function render(): string { return 'recording-address-view'; } };
            }
        };
        $this->app->instance('view', $this->views);
        $session = new Store('isolated-addresses', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new FlashNotifier(new LaravelSessionStore($session)));
        $this->createSchema();
        Address::retrieved(function (Address $address) { $this->loadedAddresses[] = $address->id; });
    }

    protected function tearDown(): void
    {
        Address::clearBootedModels();
        Model::unsetConnectionResolver();
        Model::unsetEventDispatcher();
        $this->database->getDatabaseManager()->purge();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
    }

    public static function objectActions(): array
    {
        return ['web edit' => ['web-edit'], 'web update' => ['web-update'], 'web delete' => ['web-delete'], 'web default' => ['web-default'], 'API update' => ['api-update'], 'API location' => ['api-location'], 'API default' => ['api-default']];
    }

    /** @dataProvider objectActions */
    public function testOtherAccountCannotReadWriteOrClearDefaults(string $action): void
    {
        $this->actor(22);
        $this->assertDenied($action, 101, 404);
    }

    /** @dataProvider objectActions */
    public function testMissingAddressDoesNotChangeExistingDefaults(string $action): void
    {
        $this->actor(11);
        $this->assertDenied($action, 9999, 404);
    }

    /** @dataProvider objectActions */
    public function testGuestIsDeniedBeforeQueries(string $action): void
    {
        $this->actor(null);
        $this->assertDenied($action, 101, 403, true);
    }

    /** @dataProvider objectActions */
    public function testBannedOwnerIsDeniedBeforeQueries(string $action): void
    {
        $this->actor(11, true);
        $this->assertDenied($action, 101, 403, true);
    }

    public static function ownUpdates(): array
    {
        return ['web A' => ['web-update', 11, 101], 'web B' => ['web-update', 22, 201], 'API A' => ['api-update', 11, 101], 'API B' => ['api-update', 22, 201], 'location' => ['api-location', 11, 101]];
    }

    /** @dataProvider ownUpdates */
    public function testOwnerUpdatesOnlyOwnAddressWithoutTransferringIt(string $action, int $owner, int $id): void
    {
        $this->actor($owner);
        $beforeOthers = $this->snapshotExcept($id);
        $response = $this->invoke($action, $id);
        self::assertContains($response->getStatusCode(), [200, 302]);
        $row = $this->table()->find($id);
        self::assertSame($owner, (int) $row->user_id);
        if ($action === 'api-location') {
            self::assertEquals(12.3, $row->latitude);
            self::assertEquals(45.6, $row->longitude);
            self::assertSame('Original '.$id, $row->address);
        } else {
            self::assertSame('Updated address', $row->address);
        }
        self::assertEquals($beforeOthers, $this->snapshotExcept($id));
    }

    public static function defaultActions(): array
    {
        return ['web' => ['web-default'], 'API' => ['api-default']];
    }

    /** @dataProvider defaultActions */
    public function testDefaultChangesOnlyInsideOwnerAccount(string $action): void
    {
        $this->actor(11);
        $other = $this->table()->where('user_id', 22)->get()->all();
        foreach ([102, 102, 101] as $target) {
            $this->invoke($action, $target);
            self::assertEquals([$target], $this->table()->where('user_id', 11)->where('set_default', 1)->pluck('id')->all());
        }
        self::assertEquals($other, $this->table()->where('user_id', 22)->get()->all());
    }

    /** @dataProvider defaultActions */
    public function testDefaultSaveFailureRollsBackPreviousDefault(string $action): void
    {
        $this->actor(11);
        $before = $this->snapshot();
        $this->database->getConnection()->unprepared("CREATE TRIGGER reject_new_default BEFORE UPDATE ON addresses WHEN NEW.id = 102 AND NEW.set_default = 1 BEGIN SELECT RAISE(ABORT, 'fixture default rejection'); END;");
        try {
            $this->invoke($action, 102);
            self::fail('Injected default-save failure must propagate.');
        } catch (QueryException $exception) {
            self::assertStringContainsString('fixture default rejection', $exception->getMessage());
        }
        self::assertEquals($before, $this->snapshot());
        self::assertSame(0, $this->database->getConnection()->transactionLevel());
    }

    public function testEditLoadsOnlyOwnedAddressBeforeView(): void
    {
        $this->actor(11);
        $response = $this->invoke('web-edit', 102);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame([102], $this->loadedAddresses);
        self::assertSame(102, $this->views->calls[0]['data']['address_data']->id);
        self::assertSame(102, $response->getData(true)['data']['address_data']['id']);
    }

    public function testWebDeletePreservesDefaultAndRemovesOwnNonDefault(): void
    {
        $this->actor(11);
        $this->invoke('web-delete', 101);
        self::assertNotNull($this->table()->find(101));
        self::assertCount(1, $this->app->make('flash')->messages);
        $response = $this->invoke('web-delete', 102);
        self::assertTrue($response->getData(true)['success']);
        self::assertNull($this->table()->find(102));
        self::assertNotNull($this->table()->find(201));
    }

    public function testAPIDeleteRetainsScopedNotFoundResponse(): void
    {
        $this->actor(22);
        $before = $this->snapshot();
        $response = $this->invoke('api-delete', 101);
        self::assertFalse($response->getData(true)['result']);
        self::assertSame([], $this->loadedAddresses);
        self::assertEquals($before, $this->snapshot());
        $response = $this->invoke('api-delete', 202);
        self::assertTrue($response->getData(true)['result']);
        self::assertNull($this->table()->find(202));
    }

    public function testWebCreateRejectsCrossUserCustomerIdBeforeWriting(): void
    {
        $this->actor(11);
        $this->request->merge(['customer_id' => 22]);
        $this->assertDenied('web-create', 0, 403, true);
    }

    public function testCreationBindsBothWebAndAPIAddressesToPrincipal(): void
    {
        foreach (['web-create', 'api-create'] as $action) {
            $this->actor(11);
            $this->request->merge(['user_id' => 22, 'id' => 201]);
            $this->invoke($action, 0);
            $created = $this->table()->orderByDesc('id')->first();
            self::assertSame(11, (int) $created->user_id);
            self::assertSame('Updated address', $created->address);
        }
    }

    public static function listActions(): array
    {
        return ['web list' => ['web-list'], 'web type' => ['web-type'], 'API list' => ['api-list'], 'web create' => ['web-create'], 'API create' => ['api-create'], 'API delete' => ['api-delete']];
    }

    /** @dataProvider listActions */
    public function testListCreateDeleteRejectGuestsBeforeQueries(string $action): void
    {
        $this->actor(null);
        $this->assertDenied($action, 102, 403, true);
    }

    public function testMalformedAPITargetCannotBecomeACollection(): void
    {
        $this->actor(11);
        $this->request->merge(['id' => [101, 201]]);
        $this->assertDenied('api-update', [101, 201], 404, true);
    }

    /** @dataProvider listActions */
    public function testListCreateDeleteRejectBannedUsersBeforeQueries(string $action): void
    {
        $this->actor(11, true);
        $this->assertDenied($action, 102, 403, true);
    }

    public function testListsAndTypeFilterReturnOnlyPrincipalAddresses(): void
    {
        foreach (['web-list', 'web-type', 'api-list'] as $action) {
            $this->actor(11);
            $this->loadedAddresses = [];
            $result = $this->invoke($action, 0);
            self::assertEqualsCanonicalizing([101, 102], $this->loadedAddresses);
            if ($action === 'api-list') {
                self::assertEquals([11, 11], $result->collection->pluck('user_id')->all());
            } elseif ($action === 'web-type') {
                self::assertSame(11, $result->getData(true)['user']['id']);
                self::assertSame([101, 102], array_column($result->getData(true)['data']['addresses'], 'id'));
            } elseif ($result instanceof \Inertia\Response) {
                $ref = new \ReflectionProperty($result, 'props');
                $props = $ref->getValue($result);
                self::assertEquals([101, 102], array_column($props['addresses'], 'id'));
            } else {
                self::assertEquals([11, 11], $this->views->calls[array_key_last($this->views->calls)]['data']['addresses']->pluck('user_id')->all());
            }
        }
    }

    public function testSameCustomerIdRemainsValidForSelfServiceCreation(): void
    {
        $this->actor(11);
        $this->request->merge(['customer_id' => '11']);
        self::assertSame(200, $this->invoke('web-create', 0)->getStatusCode());
        self::assertSame(11, (int) $this->table()->orderByDesc('id')->first()->user_id);
    }

    public static function selfServiceRoles(): array
    {
        return ['customer' => ['customer'], 'seller' => ['seller'], 'admin' => ['admin'], 'staff' => ['staff']];
    }

    /** @dataProvider selfServiceRoles */
    public function testActiveAccountTypesRetainTheirOwnAddressAccess(string $role): void
    {
        $this->actor(11, false, $role);
        self::assertTrue($this->invoke('api-update', 101)->getData(true)['result']);
        self::assertSame(11, (int) $this->table()->find(101)->user_id);
    }

    public function testCreateResponseUsesTheSameAuthorizedPrincipalAsTheWrite(): void
    {
        $this->actor(11);
        $otherUser = (new User())->setRawAttributes(['id' => 22, 'user_type' => 'customer']);
        $this->app->instance('auth', new RequestGuard(fn () => $otherUser, $this->request));
        Facade::clearResolvedInstance('auth');
        $response = $this->invoke('web-create', 0);
        $owners = array_column($response->getData(true)['data']['addresses'], 'user_id');
        self::assertNotEmpty($owners);
        self::assertSame([11], array_values(array_unique($owners)));
    }

    /** @dataProvider objectActions */
    public function testEquivalentLaravelRouteAllowsOwner(string $action): void
    {
        $this->actor(11);
        $response = $this->dispatch($action, 102);
        self::assertContains($response->getStatusCode(), [200, 302]);
        self::assertNotContains(201, $this->loadedAddresses);
    }

    /** @dataProvider objectActions */
    public function testEquivalentLaravelRouteDeniesOtherAccountWithoutStateChanges(string $action): void
    {
        $this->actor(22);
        $before = $this->snapshot();
        try {
            $this->dispatch($action, 102);
            self::fail('A routed request must not bypass address ownership.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(Address::class, $exception->getModel());
        }
        self::assertSame([], $this->loadedAddresses);
        self::assertSame([], $this->views->calls);
        self::assertEquals($before, $this->snapshot());
    }

    private function dispatch(string $action, int $id)
    {
        [$verb, $pattern, $controller, $method] = match ($action) {
            'web-edit' => ['GET', 'addresses/{address}/edit', AddressController::class, 'edit'],
            'web-update' => ['POST', 'addresses/update/{id}', AddressController::class, 'update'],
            'web-delete' => ['POST', 'addresses/destroy/{id}', AddressController::class, 'destroy'],
            'web-default' => ['GET', 'addresses/set-default/{id}', AddressController::class, 'set_default'],
            'api-update' => ['POST', 'api/v2/user/shipping/update', ApiAddressController::class, 'updateShippingAddress'],
            'api-location' => ['POST', 'api/v2/user/shipping/update-location', ApiAddressController::class, 'updateShippingAddressLocation'],
            'api-default' => ['POST', 'api/v2/user/shipping/make_default', ApiAddressController::class, 'makeShippingAddressDefault'],
        };
        $user = $this->request->user();
        $request = Request::create('/'.preg_replace('/\{[^}]+\}/', (string) $id, $pattern), $verb, array_merge($this->request->all(), ['id' => $id]));
        $request->headers->set('referer', 'http://localhost/my-addresses');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
        $router = $this->app->make('router');
        $router->addRoute($verb, $pattern, [$controller, $method]);

        return $router->dispatch($request);
    }

    private function actor(?int $id, bool $banned = false, string $role = 'customer'): void
    {
        $this->request = Request::create('http://localhost/addresses', 'POST', ['address' => 'Updated address', 'address_type' => 'personal', 'country_id' => 1, 'state_id' => 1, 'city_id' => 1, 'postal_code' => '12345', 'phone' => '000000', 'country_code' => '92', 'latitude' => 12.3, 'longitude' => 45.6, 'user_id' => 22]);
        $this->request->headers->set('referer', 'http://localhost/my-addresses');
        $this->request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'user_type' => $role, 'banned' => $banned]);
        $this->request->setUserResolver(fn () => $user);
        $this->app->instance('request', $this->request);
        $this->app->instance('auth', new RequestGuard(fn () => $user, $this->request));
        $redirector = new Redirector(new UrlGenerator(new RouteCollection(), $this->request));
        $redirector->setSession($this->app->make('session'));
        $this->app->instance('redirect', $redirector);
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new ResponseFactory($this->views, $redirector));
    }

    private function invoke(string $action, $id)
    {
        if (!is_array($id)) { $this->request->merge(['id' => $id, 'seller_id' => 22]); }
        $web = new AddressController();
        $api = new ApiAddressController();
        return match ($action) {
            'web-edit' => $web->edit($id), 'web-update' => $web->update($this->request, $id),
            'web-delete' => $web->destroy($id, $this->request), 'web-default' => $web->set_default($id),
            'web-create' => $web->store($this->request), 'web-list' => $web->customer_addresses(), 'web-type' => $web->changeAddressType($this->request),
            'api-update' => $api->updateShippingAddress($this->request), 'api-location' => $api->updateShippingAddressLocation($this->request),
            'api-default' => $api->makeShippingAddressDefault($this->request), 'api-delete' => $api->deleteShippingAddress($id),
            'api-create' => $api->createShippingAddress($this->request), 'api-list' => $api->addresses(),
        };
    }

    private function assertDenied(string $action, $id, int $status, bool $beforeQuery = false): void
    {
        $before = $this->snapshot();
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();
        try {
            $this->invoke($action, $id);
            self::fail('Unauthorized address operation must be denied.');
        } catch (ModelNotFoundException $exception) {
            self::assertSame(404, $status);
        } catch (HttpException $exception) {
            self::assertSame($status, $exception->getStatusCode());
        }
        if ($beforeQuery) { self::assertSame([], $connection->getQueryLog()); }
        self::assertSame([], $this->loadedAddresses);
        self::assertSame([], $this->views->calls);
        self::assertEquals($before, $this->snapshot());
    }

    private function table(): \Illuminate\Database\Query\Builder { return $this->database->getConnection()->table('addresses'); }
    private function snapshot(): array { return $this->table()->orderBy('id')->get()->all(); }
    private function snapshotExcept(int $id): array { return $this->table()->where('id', '!=', $id)->orderBy('id')->get()->all(); }

    private function createSchema(): void
    {
        $schema = $this->database->getConnection()->getSchemaBuilder();
        $schema->create('addresses', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->boolean('set_default')->default(false);
            foreach (['address', 'address_type', 'address_label', 'area', 'landmark', 'postal_code', 'phone', 'latitude', 'longitude'] as $field) { $table->text($field)->nullable(); }
            foreach (['country_id', 'state_id', 'city_id'] as $field) { $table->integer($field)->nullable(); }
            $table->timestamps();
        });
        $schema->create('users', function (Blueprint $table) { $table->integer('id')->primary(); $table->string('name'); $table->string('user_type'); });
        $schema->create('carts', function (Blueprint $table) { $table->increments('id'); $table->integer('user_id'); $table->integer('address_id')->nullable(); $table->timestamps(); });
        $schema->create('countries', function (Blueprint $table) { $table->integer('id')->primary(); $table->string('name')->nullable(); $table->boolean('status')->default(true); });
        $schema->create('states', function (Blueprint $table) { $table->integer('id')->primary(); $table->integer('country_id'); $table->boolean('status'); });
        $schema->create('cities', function (Blueprint $table) { $table->integer('id')->primary(); $table->integer('state_id'); $table->boolean('status'); });
        $schema->create('translations', function (Blueprint $table) { $table->increments('id'); $table->text('lang'); $table->text('lang_key'); $table->text('lang_value'); $table->timestamps(); });
        foreach ([[11, 101, 102], [22, 201, 202]] as [$owner, $first, $second]) {
            $this->database->getConnection()->table('users')->insert(['id' => $owner, 'name' => 'Synthetic '.$owner, 'user_type' => 'customer']);
            foreach ([$first, $second] as $id) {
                $this->table()->insert(['id' => $id, 'user_id' => $owner, 'set_default' => $id === $first, 'address' => 'Original '.$id, 'address_type' => 'personal', 'country_id' => 1, 'state_id' => 1, 'city_id' => 1]);
            }
        }
        $this->database->getConnection()->table('countries')->insert(['id' => 1, 'name' => 'Pakistan', 'status' => 1]);
        $this->database->getConnection()->table('states')->insert(['id' => 1, 'country_id' => 1, 'status' => 1]);
        $this->database->getConnection()->table('cities')->insert(['id' => 1, 'state_id' => 1, 'status' => 1]);
    }
}
