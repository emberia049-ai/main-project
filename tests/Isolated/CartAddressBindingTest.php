<?php

namespace Tests\Isolated;

use App\Http\Controllers\Api\V2\AddressController;
use App\Http\Controllers\CheckoutController;
use App\Models\Address;
use App\Models\User;
use App\Services\AddressAccess;
use App\Services\CartAddressBinding;
use Illuminate\Auth\AuthManager;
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
use Laravel\Sanctum\Guard as SanctumGuard;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CartAddressBindingTest extends TestCase
{
    private Application $app;
    private Capsule $database;
    private Request $request;
    private Store $session;
    private array $loadedAddresses = [];
    private object $views;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en'], 'auth' => ['defaults' => ['guard' => 'web'], 'guards' => ['web' => ['driver' => 'fixture'], 'sanctum' => ['driver' => 'sanctum']]], 'sanctum' => ['guard' => ['web']]]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->database = new Capsule($this->app);
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->database->setEventDispatcher(new Dispatcher($this->app));
        $this->database->bootEloquent();
        $this->app->instance('db', $this->database->getDatabaseManager());
        Cache::swap(new CacheRepository(new ArrayStore()));
        Cache::put('business_settings', collect([
            (object) ['type' => 'guest_checkout_activation', 'value' => 1],
            (object) ['type' => 'system_default_currency', 'value' => 1],
            (object) ['type' => 'symbol_format', 'value' => 1],
            (object) ['type' => 'decimal_separator', 'value' => 1],
            (object) ['type' => 'no_of_decimals', 'value' => 2],
        ]));
        $this->session = new Store('isolated-binding', new ArraySessionHandler(120));
        $this->app->instance('session', $this->session);
        $this->app->instance('flash', new FlashNotifier(new LaravelSessionStore($this->session)));
        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = []) {
                $this->calls[] = ['view' => $view, 'data' => $data];
                return new class { public function render(): string { return 'fixture'; } };
            }
        };
        $this->app->instance('view', $this->views);
        $this->schema();
        Address::retrieved(function ($address) { $this->loadedAddresses[] = $address->id; });
    }

    protected function tearDown(): void
    {
        Address::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher();
        $this->database->getDatabaseManager()->purge(); Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
        $this->app->flush(); Application::setInstance(null);
    }

    public function testAuthenticatedBindingUpdatesOnlyActiveOwnCarts(): void
    {
        $this->actor(11, ['address_id' => 102]);
        self::assertTrue((new AddressController())->updateAddressInCart($this->request)->getData(true)['result']);
        self::assertEquals([102, 102], $this->carts()->where('user_id', 11)->where('status', 1)->pluck('address_id')->all());
        self::assertEquals(101, $this->carts()->find(1003)->address_id);
        self::assertEquals(201, $this->carts()->find(2001)->address_id);
    }

    public static function invalidBindings(): array
    {
        return ['foreign address' => [11, ['address_id' => 201], 404], 'forged user' => [11, ['user_id' => 22, 'address_id' => 102], 403], 'guest impersonation' => [null, ['user_id' => 11, 'address_id' => 101], 403], 'guest saved address' => [null, ['address_id' => 101], 403], 'missing address' => [11, ['address_id' => 999], 404], 'array target' => [11, ['address_id' => [101, 201]], 404]];
    }

    /** @dataProvider invalidBindings */
    public function testInvalidBindingHasNoCartWritesOrPrivateAddressHydration(?int $actor, array $input, int $status): void
    {
        $this->actor($actor, $input); $before = $this->snapshot();
        try { (new AddressController())->updateAddressInCart($this->request); self::fail('Binding must be denied.'); }
        catch (ModelNotFoundException $e) { self::assertSame(404, $status); }
        catch (HttpException $e) { self::assertSame($status, $e->getStatusCode()); }
        self::assertSame([], $this->loadedAddresses); self::assertEquals($before, $this->snapshot());
    }

    public function testRealSanctumBearerAuthenticatesPublicBindingRoute(): void
    {
        $this->actor(null, ['address_id' => 102]);
        $this->database->getConnection()->table('personal_access_tokens')->insert(['id' => 1, 'tokenable_type' => User::class, 'tokenable_id' => 11, 'name' => 'synthetic', 'token' => hash('sha256', 'fixture-token'), 'abilities' => '["*"]']);
        $this->request->headers->set('Authorization', 'Bearer 1|fixture-token');
        self::assertTrue((new AddressController())->updateAddressInCart($this->request)->getData(true)['result']);
        self::assertSame(11, (int) $this->request->user()->id);
        self::assertSame(11, (int) auth()->id());
        self::assertEquals(102, $this->carts()->find(1001)->address_id);
        self::assertEquals(201, $this->carts()->find(2001)->address_id);
    }

    public function testInvalidBearerDoesNotDowngradeToGuest(): void
    {
        $this->actor(null, ['name' => 'Guest']); $this->request->headers->set('Authorization', 'Bearer invalid');
        $this->expectException(HttpException::class);
        try { (new AddressController())->updateAddressInCart($this->request); }
        catch (HttpException $e) { self::assertSame(401, $e->getStatusCode()); throw $e; }
    }

    public function testFreeFormGuestInfoDoesNotWriteOrReadSavedAddresses(): void
    {
        $this->actor(null, ['name' => 'Guest', 'email' => 'guest@example.test', 'address' => 'Synthetic', 'country_id' => 1, 'state_id' => 1, 'city_id' => 1, 'postal_code' => '000', 'phone' => '000']);
        $before = $this->snapshot(); $result = (new AddressController())->updateAddressInCart($this->request)->getData(true);
        self::assertTrue($result['result']); self::assertSame('Guest', $result['data']['name']);
        self::assertSame([], $this->loadedAddresses); self::assertEquals($before, $this->snapshot());
    }

    public function testSavedCartAddressCannotExposeForeignLegacyReference(): void
    {
        $this->carts()->where('id', 1001)->update(['address_id' => 201]); $this->actor(11);
        $this->expectException(ModelNotFoundException::class);
        try { (new AddressController())->getShippingInCart($this->request); }
        finally { self::assertSame([], $this->loadedAddresses); }
    }

    public function testEmptyCartAddressProducesEmptyResource(): void
    {
        $this->carts()->where('user_id', 11)->delete(); $this->actor(11);
        self::assertCount(0, (new AddressController())->getShippingInCart($this->request)->collection);
    }

    public function testGuestShippingNeedsSessionIdentityAndExcludesLoggedInRows(): void
    {
        $this->actor(null, ['temp_user_id' => 'guest-A', 'shipping_type' => 'pickup_point', 'shipping_id' => 9]);
        $this->session->put('temp_user_id', 'guest-A');
        self::assertTrue((new AddressController())->updateShippingTypeInCart($this->request)->getData(true)['result']);
        self::assertSame('pickup_point', $this->carts()->find(3001)->shipping_type);
        self::assertSame('home_delivery', $this->carts()->find(2001)->shipping_type);
    }

    public function testRawGuestIdWithoutSessionCannotMutateCart(): void
    {
        $this->actor(null, ['temp_user_id' => 'guest-A', 'shipping_type' => 'pickup_point', 'shipping_id' => 9]);
        $before = $this->snapshot();
        try { (new AddressController())->updateShippingTypeInCart($this->request); self::fail('A raw guest ID is not authority.'); }
        catch (HttpException $e) { self::assertSame(403, $e->getStatusCode()); }
        self::assertEquals($before, $this->snapshot());
    }

    public function testShippingValidatesAllReferencesBeforeFirstWrite(): void
    {
        $this->carts()->where('id', 1002)->update(['address_id' => 201]);
        $this->actor(11, ['shipping_type' => 'pickup_point', 'shipping_id' => 9]); $before = $this->snapshot();
        try { (new AddressController())->updateShippingTypeInCart($this->request); self::fail('Foreign second address must reject whole operation.'); }
        catch (ModelNotFoundException $e) { self::assertSame(Address::class, $e->getModel()); }
        self::assertNotContains(201, $this->loadedAddresses); self::assertEquals($before, $this->snapshot());
    }

    public function testShippingFailureRollsBackEarlierCartUpdates(): void
    {
        $this->actor(11, ['shipping_type' => 'pickup_point', 'shipping_id' => 9]); $before = $this->snapshot();
        $this->database->getConnection()->unprepared("CREATE TRIGGER reject_shipping BEFORE UPDATE ON carts WHEN NEW.id = 1002 BEGIN SELECT RAISE(ABORT, 'fixture shipping failure'); END;");
        $response = (new AddressController())->updateShippingTypeInCart($this->request);
        self::assertFalse($response->getData(true)['result']);
        self::assertStringNotContainsString('fixture shipping failure', $response->getContent());
        self::assertEquals($before, $this->snapshot());
    }

    public function testDeletingOwnAddressUnlinksOnlyOwnCarts(): void
    {
        $this->actor(11); app(AddressAccess::class)->deleteOwned($this->request->user(), 101);
        self::assertNull($this->carts()->find(1001)->address_id); self::assertNull($this->carts()->find(1003)->address_id);
        self::assertEquals(201, $this->carts()->find(2001)->address_id);
        self::assertNull($this->database->getConnection()->table('addresses')->find(101));
    }

    public function testWebSelectionRefreshesCartsAndSessionWithVerifiedAddress(): void
    {
        $this->actor(11, ['address_id' => 102]);
        $res = (new CheckoutController())->store_shipping_info($this->request);
        self::assertEquals([102, 102, 102], $this->carts()->where('user_id', 11)->pluck('address_id')->all());
        self::assertSame(102, $this->session->get('address_id'));
        if ($res instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($res, 'props');
            $props = $ref->getValue($res);
            self::assertSame(102, is_array($props['shippingInfo']) ? $props['shippingInfo']['id'] : $props['shippingInfo']->id);
        } else {
            $data = $this->views->calls[0]['data'];
            self::assertSame(102, $data['shipping_info']->id);
            self::assertEquals([102, 102, 102], $data['carts']->pluck('address_id')->all());
        }
        self::assertEquals(201, $this->carts()->find(2001)->address_id);
    }

    public static function webRejections(): array
    {
        return ['shipping selection' => ['store_shipping_info', ['address_id' => 201]], 'finalize saved address' => ['finalizeOrderCheckout', ['selected_address_id' => 201, 'phone' => '123']], 'session address' => ['checkout', []], 'shipping render' => ['get_shipping_info', []], 'delivery render' => ['store_delivery_info', []], 'coupon apply' => ['apply_coupon_code', []], 'coupon remove' => ['remove_coupon_code', []]];
    }

    /** @dataProvider webRejections */
    public function testWebRejectsForeignAddressBeforeCartSessionOrProfileMutation(string $method, array $input): void
    {
        $this->actor(11, $input); $this->session->put('address_id', 201);
        $this->carts()->where('id', 1001)->update(['address_id' => 201]); $before = $this->snapshot();
        try { (new CheckoutController())->$method($this->request); self::fail('Foreign web checkout address must be denied.'); }
        catch (ModelNotFoundException $e) { self::assertSame(Address::class, $e->getModel()); }
        self::assertNotContains(201, $this->loadedAddresses); self::assertEquals($before, $this->snapshot());
        self::assertSame(201, $this->session->get('address_id')); self::assertSame([], $this->views->calls);
    }

    private function actor(?int $id, array $input = []): void
    {
        $this->request = Request::create('http://localhost/checkout', 'POST', $input);
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'user_type' => 'customer', 'banned' => false]);
        $this->request->setUserResolver(fn () => $user); $this->request->setLaravelSession($this->session);
        $this->app->instance('request', $this->request);
        $auth = new AuthManager($this->app); $auth->viaRequest('fixture', fn () => $user);
        $auth->extend('sanctum', fn () => new RequestGuard(new SanctumGuard($auth, null, null), $this->request));
        $this->app->instance('auth', $auth); Facade::clearResolvedInstance('auth');
        $routes = new RouteCollection();
        foreach ([
            'payment.checkout'=>'payment/checkout',
            'checkout.shipping_info'=>'checkout/shipping_info',
            'checkout.refresh_payment_actions'=>'checkout/refresh_payment_actions',
            'checkout.delivery_info'=>'checkout/delivery_info',
            'checkout.payment_select'=>'checkout/payment_select',
            'cart'=>'cart',
            'home'=>'home',
        ] as $name => $uri) {
            $routes->add(new \Illuminate\Routing\Route('GET', $uri, ['as' => $name, 'uses' => fn () => 'unused']));
        }
        $url = new UrlGenerator($routes, $this->request);
        $this->app->instance('url', $url);
        $this->app->instance('routes', $routes);
        $redirect = new Redirector($url); $redirect->setSession($this->session);
        $this->app->instance('redirect', $redirect);
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new ResponseFactory($this->views, $redirect));
    }

    private function carts() { return $this->database->getConnection()->table('carts'); }
    private function snapshot(): array { return [$this->carts()->orderBy('id')->get()->all(), $this->database->getConnection()->table('users')->orderBy('id')->get()->all()]; }
    private function schema(): void
    {
        $s = $this->database->getConnection()->getSchemaBuilder();
        $s->create('users', function (Blueprint $t) { $t->integer('id')->primary(); $t->string('user_type'); $t->boolean('banned')->default(false); $t->string('phone')->nullable(); });
        $s->create('addresses', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('user_id'); $t->integer('country_id')->default(1); $t->integer('city_id')->default(1); $t->boolean('set_default')->default(false); $t->timestamps(); });
        $s->create('carts', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('user_id')->nullable(); $t->string('temp_user_id')->nullable(); $t->integer('address_id')->nullable(); $t->integer('status')->default(1); $t->integer('checked')->default(0); $t->string('shipping_type')->default('home_delivery'); $t->integer('shipping_cost')->default(25); $t->integer('pickup_point')->default(0); $t->integer('carrier_id')->default(0); $t->timestamps(); });
        $s->create('products', function (Blueprint $t) { $t->integer('id')->primary(); $t->string('name')->nullable(); $t->integer('unit_price')->default(100); $t->integer('tax')->default(0); $t->string('tax_type')->default('amount'); $t->integer('discount')->default(0); $t->string('discount_type')->default('amount'); });
        $s->create('countries', function (Blueprint $t) { $t->increments('id'); $t->string('name')->default('Pakistan'); });
        $s->create('cities', function (Blueprint $t) { $t->increments('id'); $t->string('name')->default('Lahore'); });
        $s->create('currencies', function (Blueprint $t) { $t->increments('id'); $t->string('name')->default('USD'); $t->string('code')->default('USD'); $t->string('symbol')->default('$'); $t->double('exchange_rate')->default(1); $t->boolean('status')->default(true); });
        $s->create('translations', function (Blueprint $t) { $t->increments('id'); $t->text('lang'); $t->text('lang_key'); $t->text('lang_value'); $t->timestamps(); });
        $s->create('personal_access_tokens', function (Blueprint $t) { $t->integer('id')->primary(); $t->string('tokenable_type'); $t->integer('tokenable_id'); $t->string('name'); $t->string('token', 64)->unique(); $t->text('abilities'); $t->timestamp('expires_at')->nullable(); $t->timestamp('last_used_at')->nullable(); $t->timestamps(); });
        $c = $this->database->getConnection(); $c->table('users')->insert([['id' => 11, 'user_type' => 'customer'], ['id' => 22, 'user_type' => 'customer']]);
        $c->table('countries')->insert(['id' => 1, 'name' => 'Pakistan']);
        $c->table('cities')->insert(['id' => 1, 'name' => 'Lahore']);
        $c->table('currencies')->insert(['id' => 1, 'name' => 'USD', 'code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1, 'status' => 1]);
        $c->table('addresses')->insert([['id' => 101, 'user_id' => 11], ['id' => 102, 'user_id' => 11], ['id' => 201, 'user_id' => 22]]);
        foreach ([[1001, 11, 101, 1, null], [1002, 11, 102, 1, null], [1003, 11, 101, 0, null], [2001, 22, 201, 1, 'guest-A'], [3001, null, null, 1, 'guest-A']] as [$id, $user, $address, $status, $guest]) { $this->carts()->insert(['id' => $id, 'user_id' => $user, 'address_id' => $address, 'status' => $status, 'temp_user_id' => $guest]); }
    }
}
