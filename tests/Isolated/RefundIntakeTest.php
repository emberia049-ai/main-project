<?php

namespace Tests\Isolated;

use App\Http\Controllers\Api\V2\RefundRequestController as ApiRefunds;
use App\Http\Controllers\BuyerRefundRequestController as WebRefunds;
use App\Models\OrderDetail;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\RefundIntake;
use App\Services\SellerRefundReview;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as Views;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundIntakeTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private RefundIntake $intake;
    private Request $request;
    private Views $views;
    private array $loaded = [];

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        \Illuminate\Support\Facades\Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        \Illuminate\Support\Facades\Cache::put('business_settings', collect([(object) ['type' => 'decimal_separator', 'value' => 1], (object) ['type' => 'no_of_decimals', 'value' => 2], (object) ['type' => 'symbol_format', 'value' => 1]]));
        \Illuminate\Support\Facades\Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);
        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());
        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new Factory($translator, $this->app));
        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends Views {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = []) {
                $this->calls[] = compact('view', 'data');
                return new class { public function render(): string { return 'refund-view'; } };
            }
        };
        $this->app->instance('view', $this->views);
        $this->app->instance('session', new Store('refund-fixture', new ArraySessionHandler(120)));
        $router = $this->app->make('router');
        foreach (['seller.refund_reason_view' => 'seller/refund-reason/{id}', 'reject_reason_show' => 'refund/reject-reason/{id}', 'customer_refund_request' => 'customer/refund-request'] as $name => $uri) {
            $router->get($uri, fn () => 'unused')->name($name);
        }
        $router->getRoutes()->refreshNameLookups();
        $this->app->instance('url', new UrlGenerator($router->getRoutes(), Request::create('/')));
        $this->app->instance('routes', $router->getRoutes());
        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('orders', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('user_id'); $t->string('code'); });
        $schema->create('order_details', function (Blueprint $t) {
            $t->integer('id')->primary(); $t->integer('order_id'); $t->integer('seller_id');
            $t->string('price'); $t->string('tax')->nullable();
        });
        if (!$schema->hasTable('translations')) {
            $schema->create('translations', function (Blueprint $t) {
                $t->increments('id'); $t->text('lang'); $t->text('lang_key'); $t->text('lang_value'); $t->timestamps();
            });
        }
        if (!$schema->hasTable('users')) {
            $schema->create('users', function (Blueprint $t) {
                $t->integer('id')->primary();
                $t->string('name')->default('Test User');
                $t->string('email')->nullable();
                $t->string('user_type')->default('customer');
                $t->boolean('banned')->default(false);
            });
            $this->table('users')->insert([
                ['id' => 11, 'name' => 'Buyer 11', 'user_type' => 'customer'],
                ['id' => 22, 'name' => 'Buyer 22', 'user_type' => 'customer'],
                ['id' => 33, 'name' => 'Seller 33', 'user_type' => 'seller'],
                ['id' => 44, 'name' => 'Seller 44', 'user_type' => 'seller'],
            ]);
        }
        $this->migration()->up();
        $this->table('orders')->insert([['id' => 1001, 'user_id' => 11, 'code' => 'OWN'], ['id' => 2001, 'user_id' => 22, 'code' => 'PRIVATE']]);
        foreach ([[5001, 1001, 33], [5002, 1001, 44], [6001, 2001, 33]] as [$id, $order, $seller]) {
            $this->table('order_details')->insert(['id' => $id, 'order_id' => $order, 'seller_id' => $seller, 'price' => '100.10', 'tax' => '0.20']);
        }
        OrderDetail::retrieved(function ($line) { $this->loaded[] = $line->id; });
        RefundRequest::retrieved(function ($claim) { $this->loaded[] = 'claim:'.$claim->id; });
        $this->intake = new RefundIntake();
        $this->actor(11);
        \Illuminate\Pagination\PaginationState::resolveUsing($this->app);
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher();
        $this->db->getDatabaseManager()->purge(); Facade::clearResolvedInstances(); Facade::setFacadeApplication(null);
        $this->app->flush(); Application::setInstance(null);
    }

    public static function entryPoints(): array
    {
        return [['service'], ['api'], ['web-submit'], ['web-page']];
    }

    /** @dataProvider entryPoints */
    public function testForeignLineDeniedBeforeHydrationValidationOrWrites(string $entry): void
    {
        $this->request->merge(['reason' => null]);
        try { $this->invoke($entry, 6001); self::fail('Foreign line accepted'); }
        catch (ModelNotFoundException $e) { self::assertSame(OrderDetail::class, $e->getModel()); }
        self::assertSame([], $this->loaded);
        self::assertSame([], $this->views->calls);
        self::assertSame(0, $this->table('refund_requests')->count());
    }

    /** @dataProvider entryPoints */
    public function testGuestAndBannedBuyerDeniedBeforeSql(string $entry): void
    {
        foreach ([null, 11] as $id) {
            $this->actor($id, true);
            $connection = $this->db->getConnection(); $connection->enableQueryLog(); $connection->flushQueryLog();
            try { $this->invoke($entry, 5001); self::fail('Inactive buyer accepted'); }
            catch (HttpException $e) { self::assertSame(403, $e->getStatusCode()); }
            self::assertSame([], $connection->getQueryLog());
        }
    }

    public static function invalidIds(): array { return [[null], [0], [-1], ['1 OR 1=1'], [[]], ['5001.0'], [999999]]; }

    /** @dataProvider invalidIds */
    public function testInvalidTargetsDoNotCreateClaims($id): void
    {
        try { $this->intake->submit($this->request->user(), $id, 'Reason'); self::fail('Invalid target accepted'); }
        catch (ModelNotFoundException $e) { self::assertSame(999999, $id); }
        catch (HttpException $e) { self::assertSame(404, $e->getStatusCode()); }
        self::assertSame(0, $this->table('refund_requests')->count());
    }

    public function testApiIgnoresForgedAuthorityAndMoneyAndRetriesReturnOriginalClaim(): void
    {
        // Seed translation cache to keep the real API response helper inside this fixture.
        \Illuminate\Support\Facades\Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        \Illuminate\Support\Facades\Cache::put('business_settings', collect([(object) ['type' => 'decimal_separator', 'value' => 1], (object) ['type' => 'no_of_decimals', 'value' => 2], (object) ['type' => 'symbol_format', 'value' => 1]]));
        \Illuminate\Support\Facades\Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);
        \Illuminate\Support\Facades\Cache::put('translations-en', collect(['request_sent' => 'Request Sent', 'a_request_already_exists_for_this_order_line' => 'Already submitted']));
        if (!$this->db->getConnection()->getSchemaBuilder()->hasTable('translations')) {
            $this->db->getConnection()->getSchemaBuilder()->create('translations', function (Blueprint $t) {
                $t->increments('id'); $t->string('lang'); $t->string('lang_key'); $t->text('lang_value'); $t->timestamps();
            });
        }
        $first = $this->invoke('api', 5001)->getData(true);
        self::assertTrue($first['created']);
        $row = $this->table('refund_requests')->first();
        self::assertSame(11, (int) $row->user_id); self::assertSame(1001, (int) $row->order_id);
        self::assertSame(33, (int) $row->seller_id); self::assertEquals('100.30', $row->refund_amount);
        foreach (['seller_approval', 'admin_approval', 'admin_seen', 'refund_status'] as $field) { self::assertSame(0, (int) $row->$field); }
        $this->request->merge(['reason' => 'Changed reason']);
        $second = $this->invoke('api', 5001)->getData(true);
        self::assertFalse($second['created']); self::assertSame($first['refund_request_id'], $second['refund_request_id']);
        self::assertSame(1, $this->table('refund_requests')->count());
        self::assertSame('Original reason', $this->table('refund_requests')->first()->reason);
    }

    public function testCompletedOrRejectedClaimIsNotOverwrittenOrReopened(): void
    {
        $result = $this->invoke('service', 5001);
        foreach ([1, 2] as $status) {
            $this->table('refund_requests')->where('id', $result['claim']->id)->update(['refund_status' => $status, 'reject_reason' => 'Preserve history']);
            $repeat = $this->invoke('service', 5001);
            self::assertFalse($repeat['created']); self::assertSame($status, (int) $repeat['claim']->refund_status);
            self::assertSame('Preserve history', $repeat['claim']->reject_reason);
        }
    }

    public static function badReasons(): array { return [[null], [''], [[]], [str_repeat('x', 5001)]]; }
    /** @dataProvider badReasons */
    public function testReasonValidationPreventsWrites($reason): void
    {
        try { $this->intake->submit($this->request->user(), 5001, $reason); self::fail('Invalid reason accepted'); }
        catch (ValidationException $e) { self::assertArrayHasKey('reason', $e->errors()); }
        self::assertSame(0, $this->table('refund_requests')->count());
    }

    public static function badAmounts(): array { return [['-1'], ['1e2'], ['0.001'], ['99999999999999999.99'], ['NaN']]; }
    /** @dataProvider badAmounts */
    public function testAmbiguousOrOverflowingSavedAmountsRequireReview(string $price): void
    {
        $this->table('order_details')->where('id', 5001)->update(['price' => $price]);
        try { $this->invoke('service', 5001); self::fail('Unsafe amount accepted'); }
        catch (HttpException $e) { self::assertSame(409, $e->getStatusCode()); }
        self::assertSame(0, $this->table('refund_requests')->count());
    }

    public function testInconsistentHistoricalClaimIsNeitherDisclosedNorOverwritten(): void
    {
        $this->invoke('service', 5001);
        $this->table('refund_requests')->update(['user_id' => 22]); $this->loaded = [];
        try { $this->invoke('service', 5001); self::fail('Inconsistent claim accepted'); }
        catch (HttpException $e) { self::assertSame(409, $e->getStatusCode()); }
        self::assertNotContains('claim:1', $this->loaded);
        self::assertSame(22, (int) $this->table('refund_requests')->first()->user_id);
    }

    public function testListsAndReasonViewsRejectForeignAndMismatchedHistory(): void
    {
        $own = $this->invoke('service', 5001)['claim'];
        $other = $this->intake->submit((new User())->setRawAttributes(['id' => 22]), 6001, 'Private')['claim'];
        $this->table('refund_requests')->insert(['user_id' => 11, 'order_id' => 1001, 'order_detail_id' => 5002, 'seller_id' => 999, 'reason' => 'Bad seller', 'refund_amount' => 1]);
        self::assertSame([$own->id], $this->intake->claims($this->request->user())->pluck('id')->all());
        $web = new WebRefunds(); $webRes = $web->customer_index($this->intake);
        if ($webRes instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($webRes, 'props');
            $props = $ref->getValue($webRes);
            self::assertSame([$own->id], collect($props['refunds'])->pluck('id')->all());
        } else {
            self::assertSame([$own->id], $this->views->calls[0]['data']['refunds']->pluck('id')->all());
        }
        self::assertSame([$own->id], (new ApiRefunds())->get_list()->collection->pluck('id')->all());
        $reasonRes = $web->reject_reason_view($own->id, $this->intake);
        if ($reasonRes instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($reasonRes, 'props');
            $props = $ref->getValue($reasonRes);
            self::assertSame($own->id, $props['refund']['id']);
        } else {
            $lastView = end($this->views->calls);
            self::assertSame($own->id, $lastView['data']['refund']->id);
        }
        $this->loaded = [];
        try { $web->reject_reason_view($other->id, $this->intake); self::fail('Foreign reason disclosed'); }
        catch (ModelNotFoundException $e) { self::assertSame(RefundRequest::class, $e->getModel()); }
        self::assertSame([], $this->loaded);
        $this->table('refund_requests')->where('id', $own->id)->update(['order_detail_id' => 99999]);
        self::assertSame(0, $this->intake->claims($this->request->user())->count());
    }

    public function testBuyerRouteUsesPathLineAndRedirectsWithSuccess(): void
    {
        $router = $this->app->make('router');
        $router->post('refund-request-send/{id}', [WebRefunds::class, 'request_store']);
        $request = Request::create('/refund-request-send/5001', 'POST', ['id' => 6001, 'reason' => 'Route reason']);
        $request->setUserResolver(fn () => $this->request->user());
        $this->app->instance('request', $request);
        $response = $router->dispatch($request);
        self::assertSame(302, $response->getStatusCode());
        self::assertStringEndsWith('/sent-refund-request', $response->getTargetUrl());
        self::assertSame(5001, (int) $this->table('refund_requests')->first()->order_detail_id);
    }

    public function testBuyerRouteRejectsForeignLineBeforeRenderingOrWriting(): void
    {
        $router = $this->app->make('router');
        $router->get('refund-request/{id}', [WebRefunds::class, 'refund_request_send_page']);
        $request = Request::create('/refund-request/6001', 'GET');
        $user = $this->request->user(); $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
        try { $router->dispatch($request); self::fail('Foreign route accepted'); }
        catch (ModelNotFoundException $e) { self::assertSame(OrderDetail::class, $e->getModel()); }
        self::assertSame([], $this->loaded); self::assertSame([], $this->views->calls);
        self::assertSame(0, $this->table('refund_requests')->count());
    }

    public function testGuestListAndReasonEntryPointsDenyBeforeSql(): void
    {
        $this->actor(null);
        $connection = $this->db->getConnection(); $connection->enableQueryLog(); $connection->flushQueryLog();
        foreach (['api-list', 'web-list', 'web-reason'] as $entry) {
            try {
                match ($entry) {
                    'api-list' => (new ApiRefunds())->get_list(),
                    'web-list' => (new WebRefunds())->customer_index($this->intake),
                    'web-reason' => (new WebRefunds())->reject_reason_view(1, $this->intake),
                };
                self::fail('Guest read accepted');
            } catch (HttpException $e) { self::assertSame(403, $e->getStatusCode()); }
        }
        self::assertSame([], $connection->getQueryLog()); self::assertSame([], $this->views->calls);
    }

    public function testSellerWebScopesListReasonAndWritesToOwnClaims(): void
    {
        $claim = $this->invoke('service', 5001)['claim'];
        $this->actor(33, false, 'seller');
        $service = new \App\Services\SellerRefundReview(); $controller = new \App\Http\Controllers\SellerRefundRequestController();
        $vendorRes = $controller->vendor_index($service); $reasonRes = $controller->reason_view($claim->id, $service);
        if ($vendorRes instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($vendorRes, 'props');
            $props = $ref->getValue($vendorRes);
            $refundList = $props['refunds'] instanceof \Illuminate\Pagination\AbstractPaginator ? $props['refunds']->pluck('id')->all() : collect($props['refunds'])->pluck('id')->all();
            self::assertSame([$claim->id], $refundList);
        } else {
            self::assertSame([$claim->id], $this->views->calls[0]['data']['refunds']->pluck('id')->all());
        }
        if ($reasonRes instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($reasonRes, 'props');
            $props = $ref->getValue($reasonRes);
            self::assertSame($claim->id, $props['refund']['id']);
        } else {
            self::assertSame($claim->id, $this->views->calls[1]['data']['refund']->id);
        }
        $this->request->merge(['refund_id' => $claim->id, 'seller_id' => 44, 'admin_approval' => 1]);
        self::assertSame(302, $controller->request_approval_vendor($this->request, $service)->getStatusCode());
        $row = $claim->fresh(); self::assertSame(1, (int) $row->seller_approval); self::assertSame(0, (int) $row->admin_approval); self::assertSame(0, (int) $row->refund_status);
        $this->actor(44, false, 'seller'); $this->loaded = []; $this->views->calls = [];
        $this->request->merge(['refund_id' => $claim->id, 'reject_reason' => 'Injected']);
        foreach (['reason', 'reject', 'approve', 'rejection-reason'] as $action) {
            try {
                match ($action) {
                    'reason' => $controller->reason_view($claim->id, $service),
                    'reject' => $controller->reject_refund_request($this->request, $service),
                    'approve' => $controller->request_approval_vendor($this->request, $service),
                    'rejection-reason' => $controller->reject_reason_view($claim->id, $service),
                };
                self::fail('Foreign seller web action accepted');
            } catch (ModelNotFoundException $e) { self::assertSame(RefundRequest::class, $e->getModel()); }
        }
        self::assertSame([], $this->loaded); self::assertSame([], $this->views->calls);
        self::assertNull($this->table('refund_requests')->first()->reject_reason);
    }

    public function testFreshMigrationIsIdempotentAndPreventsDuplicateLine(): void
    {
        $this->invoke('service', 5001); $this->migration()->up();
        self::assertSame(1, $this->table('refund_requests')->count());
        try { $this->table('refund_requests')->insert(['user_id' => 11, 'order_id' => 1001, 'order_detail_id' => 5001, 'seller_id' => 33, 'reason' => 'Duplicate', 'refund_amount' => 1]); self::fail('Duplicate inserted'); }
        catch (\Illuminate\Database\QueryException $e) { self::assertStringContainsString('UNIQUE', $e->getMessage()); }
        try { $this->migration()->down(); self::fail('History dropped'); }
        catch (\LogicException $e) { self::assertSame(1, $this->table('refund_requests')->count()); }
    }

    public function testInsertFailureRollsBackAndRetryCanSucceed(): void
    {
        $this->db->getConnection()->statement("CREATE TRIGGER fail_refund BEFORE INSERT ON refund_requests BEGIN SELECT RAISE(ABORT, 'fixture failure'); END");
        try { $this->invoke('service', 5001); self::fail('Injected failure ignored'); }
        catch (\Illuminate\Database\QueryException $e) { self::assertStringContainsString('fixture failure', $e->getMessage()); }
        self::assertSame(0, $this->db->getConnection()->transactionLevel());
        self::assertSame(0, $this->table('refund_requests')->count());
        $this->db->getConnection()->statement('DROP TRIGGER fail_refund');
        self::assertTrue($this->invoke('service', 5001)['created']);
    }

    public function testRealBuyerViewsRenderEscapedTextAndWorkingForm(): void
    {
        $files = new Filesystem(); $cache = sys_get_temp_dir().'/bighouz-refund-view-'.bin2hex(random_bytes(8));
        $files->makeDirectory($cache.'/views/frontend/layouts', 0755, true);
        $files->put($cache.'/views/frontend/layouts/user_panel.blade.php', "@yield('panel_content')");
        $files->makeDirectory($cache.'/views/seller/layouts', 0755, true);
        $files->put($cache.'/views/seller/layouts/app.blade.php', "@yield('panel_content')");
        try {
            $resolver = new EngineResolver(); $resolver->register('blade', fn () => new CompilerEngine(new BladeCompiler($files, $cache)));
            $views = new Views($resolver, new FileViewFinder($files, [$cache.'/views', resource_path('views')]), new Dispatcher($this->app));
            $views->setContainer($this->app); $views->share('errors', new ViewErrorBag()); $this->app->instance('view', $views);
            $views->addNamespace('pagination', dirname(__DIR__, 2).'/vendor/laravel/framework/src/Illuminate/Pagination/resources/views');
            \Illuminate\Pagination\Paginator::viewFactoryResolver(fn () => $views);
            $line = $this->intake->ownedLine($this->request->user(), 5001); $line->setRelation('product', (object) ['name' => '<script>item</script>']);
            $html = $views->make('frontend.user.refunds.create', compact('line'))->render();
            self::assertStringContainsString('refund-request-send/5001', $html); self::assertStringContainsString('name="_token"', $html);
            self::assertStringContainsString('&lt;script&gt;item&lt;/script&gt;', $html); self::assertStringContainsString('for="refund-reason"', $html);
            $refund = $this->intake->submit($this->request->user(), 5001, '<script>reason</script>')['claim'];
            $refund->reject_reason = '<script>rejection</script>';
            $html = $views->make('frontend.user.refunds.reason', compact('refund'))->render();
            self::assertStringContainsString('&lt;script&gt;rejection&lt;/script&gt;', $html);
            $refunds = new \Illuminate\Pagination\LengthAwarePaginator([$refund], 1, 10);
            $html = $views->make('frontend.user.refunds.index', compact('refunds'))->render();
            self::assertStringContainsString('&lt;script&gt;reason&lt;/script&gt;', $html);
            self::assertStringContainsString('Awaiting monetary eligibility review', $html);
            $html = $views->make('seller.refunds.index', compact('refunds'))->render();
            self::assertStringContainsString('&lt;script&gt;reason&lt;/script&gt;', $html);
            $html = $views->make('seller.refunds.show', compact('refund'))->render();
            self::assertStringContainsString('name="_token"', $html);
            self::assertStringContainsString('for="seller-refund-reason"', $html);
            self::assertStringContainsString('&lt;script&gt;reason&lt;/script&gt;', $html);
        } finally {
            \Illuminate\Pagination\Paginator::viewFactoryResolver(fn () => app('view'));
            if (dirname(realpath($cache)) !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($cache), 'bighouz-refund-view-')) { throw new \RuntimeException('Unsafe fixture cleanup'); }
            $files->deleteDirectory($cache);
        }
    }

    public function testSecondSubmitReturnsOriginalClaimAndSellerApprovalWritesNoPayment(): void
    {
        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('wallets', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id');
            $table->decimal('amount', 19, 2);
            $table->timestamps();
        });
        $schema->create('refund_operations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('refund_request_id')->nullable();
            $table->string('state')->nullable();
            $table->timestamps();
        });

        $first = $this->intake->submit($this->request->user(), 5001, 'Original reason');
        $second = $this->intake->submit($this->request->user(), 5001, 'Changed reason');
        self::assertFalse($second['created']);
        self::assertSame($first['claim']->id, $second['claim']->id);
        self::assertSame(0, (int) $second['claim']->refund_status);

        $seller = (new User())->setRawAttributes(['id' => 33, 'user_type' => 'seller', 'banned' => false]);
        (new SellerRefundReview())->decide($seller, $first['claim']->id, 'approve');

        self::assertSame(0, $this->table('wallets')->count());
        self::assertSame(0, $this->table('refund_operations')->count());
        self::assertSame(0, (int) $this->table('refund_requests')->value('refund_status'));
        self::assertSame(1, (int) $this->table('refund_requests')->value('seller_approval'));
    }

    private function actor(?int $id, bool $banned = false, string $role = 'customer'): void
    {
        $this->request = Request::create('/refund', 'POST', ['reason' => 'Original reason', 'user_id' => 22, 'order_id' => 2001, 'seller_id' => 999, 'refund_amount' => 999999, 'refund_status' => 1]);
        $user = $id === null ? null : (new User())->setRawAttributes(['id' => $id, 'banned' => $banned, 'user_type' => $role]);
        $this->request->setUserResolver(fn () => $user); $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);
        $routes = new RouteCollection();
        foreach (['customer_refund_request' => 'sent-refund-request', 'refund_request_send' => 'refund-request-send/{id}', 'reject_reason_show' => 'refund-request-reject-reason/{id}', 'seller.vendor_refund_request' => 'seller/refund-request', 'seller.reason_show' => 'seller/refund-request-reason/{id}', 'seller.refund_reason_view' => 'seller/refund-reason/{id}', 'seller.vendor_refund_approval' => 'seller/refund-review-approval', 'seller.request_approval_vendor' => 'seller/refund-review-approval', 'seller.reject_refund_request' => 'seller/reject-refund-request'] as $name => $path) {
            $routes->add(new Route('GET', $path, ['as' => $name, 'uses' => fn () => 'unused']));
        }
        $url = new UrlGenerator($routes, $this->request); $this->app->instance('url', $url);
        $redirect = new Redirector($url); $redirect->setSession($this->app->make('session')); $this->app->instance('redirect', $redirect);
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new ResponseFactory($this->views, $redirect));
    }

    private function invoke(string $entry, $id)
    {
        $this->request->merge(['id' => $id]);
        return match ($entry) {
            'service' => $this->intake->submit($this->request->user(), $id, $this->request->reason),
            'api' => (new ApiRefunds())->send($this->request),
            'web-submit' => (new WebRefunds())->request_store($this->request, $id, $this->intake),
            'web-page' => (new WebRefunds())->refund_request_send_page($id, $this->intake),
        };
    }
    private function table(string $name) { return $this->db->getConnection()->table($name); }
    private function migration() { return require dirname(__DIR__, 2).'/database/migrations/2026_10_25_130000_create_refund_requests_if_missing.php'; }
}
