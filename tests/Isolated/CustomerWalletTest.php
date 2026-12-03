<?php

namespace Tests\Isolated;

use App\Http\Controllers\WalletController;
use App\Http\Controllers\AizUploadController;
use App\Http\Controllers\Api\V2\WalletController as ApiWalletController;
use App\Models\CustomerWalletDepositRequest;
use App\Models\TransferPaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletOrderRefund;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\Factory as ValidationFactory;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use Inertia\Response as InertiaResponse;
use PHPUnit\Framework\TestCase;

class CustomerWalletTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private WalletController $controller;

    protected function setUp(): void
    {
        if (!class_exists('Auth', false)) class_alias(\Illuminate\Support\Facades\Auth::class, 'Auth');
        if (!class_exists('Route', false)) class_alias(\Illuminate\Support\Facades\Route::class, 'Route');
        if (!class_exists('Cache', false)) class_alias(\Illuminate\Support\Facades\Cache::class, 'Cache');
        if (!class_exists('App', false)) class_alias(\Illuminate\Support\Facades\App::class, 'App');
        if (!class_exists('Session', false)) class_alias(\Illuminate\Support\Facades\Session::class, 'Session');
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        Cache::put('business_settings', collect([
            (object) ['type' => 'decimal_separator', 'value' => 1],
            (object) ['type' => 'no_of_decimals', 'value' => 2],
            (object) ['type' => 'symbol_format', 'value' => 1],
        ]));
        Cache::put('system_default_currency', (object) ['code' => 'USD', 'symbol' => '$', 'exchange_rate' => 1]);

        $this->db = new Capsule($this->app);
        $this->db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $this->db->setEventDispatcher(new Dispatcher($this->app));
        $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema', fn () => $this->db->getConnection()->getSchemaBuilder());

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new ValidationFactory($translator, $this->app));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'wallet-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);
        $session = new Store('wallet-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('addons', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('unique_identifier');
            $t->string('version')->nullable();
            $t->boolean('activated')->default(0);
            $t->string('image')->nullable();
            $t->timestamps();
        });

        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('Buyer');
            $t->string('user_type')->default('customer');
            $t->decimal('balance', 19, 2)->default(0.00);
            $t->boolean('banned')->default(0);
            $t->integer('customer_package_id')->nullable();
            $t->integer('remaining_uploads')->default(0);
            $t->timestamps();
        });

        $schema->create('customer_packages', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('product_upload')->default(0);
            $t->timestamps();
        });

        $schema->create('customer_package_payments', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->integer('customer_package_id');
            $t->boolean('offline_payment')->default(0);
            $t->boolean('approval')->default(0);
            $t->timestamps();
        });

        $schema->create('permissions', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name');
            $t->string('guard_name')->default('web');
            $t->string('section')->nullable();
            $t->timestamps();
            $t->unique(['name', 'guard_name']);
        });
        $schema->create('roles', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('name');
            $t->string('guard_name');
            $t->timestamps();
            $t->unique(['name', 'guard_name']);
        });
        $schema->create('role_has_permissions', function (Blueprint $t) {
            $t->unsignedBigInteger('permission_id');
            $t->unsignedBigInteger('role_id');
            $t->primary(['permission_id', 'role_id']);
        });
        $schema->create('model_has_roles', function (Blueprint $t) {
            $t->unsignedBigInteger('role_id');
            $t->string('model_type');
            $t->unsignedBigInteger('model_id');
            $t->index(['model_id', 'model_type']);
            $t->primary(['role_id', 'model_id', 'model_type']);
        });
        $schema->create('model_has_permissions', function (Blueprint $t) {
            $t->unsignedBigInteger('permission_id');
            $t->string('model_type');
            $t->unsignedBigInteger('model_id');
            $t->index(['model_id', 'model_type']);
            $t->primary(['permission_id', 'model_id', 'model_type']);
        });

        $schema->create('uploads', function (Blueprint $t) {
            $t->increments('id');
            $t->string('file_original_name')->nullable();
            $t->string('file_name');
            $t->integer('user_id')->nullable();
            $t->string('extension')->nullable();
            $t->string('type')->nullable();
            $t->integer('file_size')->default(0);
            $t->string('external_link')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        $schema->create('wallets', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2);
            $t->string('payment_method')->nullable();
            $t->text('payment_details')->nullable();
            $t->boolean('approval')->default(0);
            $t->boolean('offline_payment')->default(0);
            $t->string('reciept')->nullable();
            $t->timestamps();
        });

        $schema->create('wallet_transactions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('wallet_id')->nullable();
            $t->integer('user_id');
            $t->integer('order_id')->nullable();
            $t->decimal('amount', 19, 2);
            $t->string('type');
            $t->string('source');
            $t->integer('source_user_id')->nullable();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        $schema->create('customer_wallet_deposit_requests', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->decimal('amount', 19, 2);
            $t->string('status')->default('pending');
            $t->string('payment_method')->nullable();
            $t->string('payment_receipt')->nullable();
            $t->timestamps();
        });

        $schema->create('transfer_payment_methods', function (Blueprint $t) {
            $t->increments('id');
            $t->boolean('status')->default(1);
            $t->string('type')->nullable();
            $t->string('slug');
            $t->string('title');
            $t->string('account_title')->nullable();
            $t->string('account_no')->nullable();
            $t->string('iban')->nullable();
            $t->string('image')->nullable();
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->controller = new WalletController();
        $this->actor(11, 'customer', 250.75);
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

    public function testCustomerWalletIndexReturnsInertiaResponseWithTransactionsAndBalance(): void
    {
        $this->actor(11, 'customer', 150.00);

        // Seed wallet transactions for user 11 and user 22
        $this->db->getConnection()->table('wallet_transactions')->insert([
            ['id' => 1, 'user_id' => 11, 'amount' => 50.00, 'type' => 'credit', 'source' => 'manual_deposit', 'description' => 'Deposit bonus', 'created_at' => now()->subDay()],
            ['id' => 2, 'user_id' => 11, 'amount' => 20.00, 'type' => 'debit', 'source' => 'order_payment', 'description' => 'Order checkout', 'created_at' => now()],
            ['id' => 3, 'user_id' => 22, 'amount' => 999.00, 'type' => 'credit', 'source' => 'secret_deposit', 'description' => 'Foreign user transaction', 'created_at' => now()],
        ]);

        $this->db->getConnection()->table('transfer_payment_methods')->insert([
            ['id' => 1, 'status' => 1, 'slug' => 'bank-transfer', 'title' => 'Bank Wire', 'account_title' => 'Bighouz LLC', 'account_no' => '123456', 'iban' => 'PK00TEST'],
            ['id' => 2, 'status' => 0, 'slug' => 'disabled-method', 'title' => 'Disabled Bank', 'account_title' => '', 'account_no' => '', 'iban' => ''],
        ]);

        $response = $this->controller->index();
        self::assertInstanceOf(InertiaResponse::class, $response);

        $ref = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Wallet/Index', $ref->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertSame(150.00, $props['rawBalance']);
        self::assertCount(2, $props['transactions']);
        self::assertSame([2, 1], array_column($props['transactions'], 'id'));
        self::assertNotContains(3, array_column($props['transactions'], 'id'));

        // Check active transfer methods
        self::assertCount(1, $props['transferPaymentMethods']);
        self::assertSame('bank-transfer', $props['transferPaymentMethods'][0]['slug']);

        // Check required route contracts
        self::assertArrayHasKey('recharge', $props['routes']);
        self::assertArrayHasKey('depositStore', $props['routes']);
        self::assertArrayHasKey('depositRequests', $props['routes']);
    }

    public function testCustomerDepositRequestsReturnsInertiaResponseFilteredByOwner(): void
    {
        $this->actor(11, 'customer', 200.00);

        // Seed deposit requests for user 11 and user 22
        $this->db->getConnection()->table('customer_wallet_deposit_requests')->insert([
            ['id' => 101, 'user_id' => 11, 'amount' => 100.00, 'status' => 'approved', 'payment_method' => 'bank-wire', 'payment_receipt' => 'receipts/test1.pdf', 'created_at' => now()->subDays(2)],
            ['id' => 102, 'user_id' => 11, 'amount' => 50.00, 'status' => 'pending', 'payment_method' => 'bank-wire', 'payment_receipt' => 'receipts/test2.jpg', 'created_at' => now()],
            ['id' => 201, 'user_id' => 22, 'amount' => 777.00, 'status' => 'pending', 'payment_method' => 'bank-wire', 'payment_receipt' => 'receipts/foreign.pdf', 'created_at' => now()],
        ]);

        $response = $this->controller->customer_deposit_requests($this->request);
        self::assertInstanceOf(InertiaResponse::class, $response);

        $ref = new \ReflectionProperty($response, 'component');
        self::assertSame('Customer/Wallet/DepositRequests', $ref->getValue($response));

        $propsRef = new \ReflectionProperty($response, 'props');
        $props = $propsRef->getValue($response);

        self::assertCount(2, $props['requests']);
        self::assertSame([102, 101], array_column($props['requests'], 'id'));
        self::assertNotContains(201, array_column($props['requests'], 'id'));

        self::assertArrayHasKey('walletIndex', $props['routes']);
        self::assertArrayHasKey('depositStore', $props['routes']);
    }

    public function testOfflineRechargeRequestRejectsBinaryApprovalRouteAsRetired(): void
    {
        $routes = file_get_contents(base_path('routes/offline_payment.php'));
        self::assertStringNotContainsString('updateApproved', $routes);
        self::assertStringContainsString("'reject'", file_get_contents(base_path('app/Http/Controllers/Admin/DepositRequestController.php')));
    }

    public function testOfflineApprovalRoutesDenyUnauthorizedActorsBeforeReadingRecords(): void
    {
        $this->seedApprovalFixtures();
        $router = $this->offlinePaymentRouter();
        $connection = $this->db->getConnection();
        $connection->enableQueryLog();

        foreach ([
            ['/offline-wallet-recharge-requests/601/approve', 'approve_offline_wallet_recharges'],
            ['/offline-customer-package-payment/approved', 'approve_offline_customer_package_payments'],
        ] as [$path, $permission]) {
            $request = Request::create($path, 'POST');
            $request->setUserResolver(fn () => $this->approvalActor([]));
            $connection->flushQueryLog();
            try {
                $this->dispatchOfflineRequest($router, $request);
                self::fail('Unauthorized approval route was accepted.');
            } catch (HttpException $exception) {
                self::assertSame(403, $exception->getStatusCode());
            }
            self::assertSame([], $connection->getQueryLog(), $permission . ' must deny before target lookup.');
        }
        self::assertSame(10.0, (float) $connection->table('users')->where('id', 501)->value('balance'));
        self::assertSame(4, (int) $connection->table('users')->where('id', 502)->value('remaining_uploads'));
    }

    public function testOfflineApprovalRoutesFailClosedForWalletAndGrantPackageEntitlementsOnce(): void
    {
        $this->seedApprovalFixtures();
        $router = $this->offlinePaymentRouter();

        $walletRequest = Request::create('/offline-wallet-recharge-requests/601/approve', 'POST');
        $walletRequest->setUserResolver(fn () => $this->approvalActor(['approve_offline_wallet_recharges']));
        $this->dispatchOfflineRequest($router, $walletRequest);
        self::assertSame('approved', $this->db->getConnection()->table('customer_wallet_deposit_requests')->where('id', 601)->value('status'));
        self::assertSame(35.0, (float) $this->db->getConnection()->table('wallets')->where('id', 602)->value('amount'));
        $this->dispatchOfflineRequest($router, $walletRequest);
        self::assertSame(1, (int) $this->db->getConnection()->table('wallet_transactions')->where('source', 'manual_deposit:601')->count());

        $packageRequest = Request::create('/offline-customer-package-payment/approved', 'POST', ['id' => 701, 'status' => 1]);
        $packageRequest->setUserResolver(fn () => $this->approvalActor(['approve_offline_customer_package_payments']));
        self::assertSame('1', $this->dispatchOfflineRequest($router, $packageRequest)->getContent());
        self::assertSame(9, (int) $this->db->getConnection()->table('users')->where('id', 502)->value('remaining_uploads'));
        self::assertSame('1', $this->dispatchOfflineRequest($router, $packageRequest)->getContent());
        self::assertSame(9, (int) $this->db->getConnection()->table('users')->where('id', 502)->value('remaining_uploads'));
        self::assertSame(1, (int) $this->db->getConnection()->table('customer_package_payments')->where('id', 701)->value('approval'));

        $packageRequest->merge(['status' => 0]);
        try {
            $this->dispatchOfflineRequest($router, $packageRequest);
            self::fail('An approved package entitlement was reverted.');
        } catch (HttpException $exception) {
            self::assertSame(409, $exception->getStatusCode());
        }
        self::assertSame(35.0, (float) $this->db->getConnection()->table('wallets')->where('id', 602)->value('amount'));
        self::assertSame(9, (int) $this->db->getConnection()->table('users')->where('id', 502)->value('remaining_uploads'));
    }

    public function testDepositRejectionHasExplicitStatusAndCannotBeReversed(): void
    {
        $this->seedApprovalFixtures();
        $router = $this->offlinePaymentRouter();
        $request = Request::create('/offline-wallet-recharge-requests/601/reject', 'POST', [], [], [], ['HTTP_REFERER' => '/admin/deposit-requests']);
        $request->setUserResolver(fn () => $this->approvalActor(['approve_offline_wallet_recharges']));
        $this->dispatchOfflineRequest($router, $request);
        self::assertSame('rejected', $this->db->getConnection()->table('customer_wallet_deposit_requests')->where('id', 601)->value('status'));
        self::assertSame(0, (int) $this->db->getConnection()->table('wallet_transactions')->count());
        $this->dispatchOfflineRequest($router, $request);
        self::assertSame('rejected', $this->db->getConnection()->table('customer_wallet_deposit_requests')->where('id', 601)->value('status'));
    }

    public function testUploadPreviewInfoDeleteAndDownloadCannotCrossUserBoundary(): void
    {
        $this->db->getConnection()->table('uploads')->insert([
            ['id' => 901, 'file_name' => 'uploads/all/owner.pdf', 'file_original_name' => 'owner', 'user_id' => 11, 'extension' => 'pdf', 'type' => 'document'],
            ['id' => 902, 'file_name' => 'uploads/all/other.pdf', 'file_original_name' => 'other', 'user_id' => 22, 'extension' => 'pdf', 'type' => 'document'],
        ]);
        $this->actor(11, 'customer');
        $controller = new AizUploadController();
        $customer = $this->request->user();
        $requestFor = static function (string $path, string $method = 'GET', array $input = []) use ($customer): Request {
            $request = Request::create($path, $method, $input);
            $request->setUserResolver(fn () => $customer);
            return $request;
        };
        self::assertCount(0, $controller->get_preview_files($requestFor('/aiz-uploader/get_file_by_ids', 'POST', ['ids' => '902'])));
        foreach ([
            fn () => $controller->file_info($requestFor('/file-info', 'POST', ['id' => 902])),
            fn () => $controller->destroy(902, $requestFor('/upload/delete', 'POST')),
            fn () => $controller->attachment_download($requestFor('/download'), 902),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('A customer accessed another user\'s uploaded file.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
                self::assertTrue(true);
            }
        }
        self::assertSame(2, (int) $this->db->getConnection()->table('uploads')->count());
    }

    public function testWalletSchemaMigrationImportsLegacyRequestsWithoutRecreditingApprovedRows(): void
    {
        $this->db->getConnection()->table('users')->insert(['id' => 980, 'name' => 'Legacy wallet', 'balance' => 40]);
        $this->db->getConnection()->table('wallets')->insert([
            ['id' => 9801, 'user_id' => 980, 'amount' => '25.00', 'payment_method' => 'bank', 'payment_details' => 'REF-A', 'approval' => 1, 'offline_payment' => 1, 'reciept' => 'old/paid.pdf'],
            ['id' => 9802, 'user_id' => 980, 'amount' => '15.00', 'payment_method' => 'bank', 'payment_details' => 'REF-B', 'approval' => 0, 'offline_payment' => 1, 'reciept' => 'old/pending.pdf'],
        ]);
        $migration = require base_path('database/migrations/2026_12_02_100000_add_offline_wallet_request_fields.php');
        $migration->up();
        $migration->up();
        $rows = $this->db->getConnection()->table('customer_wallet_deposit_requests')->orderBy('source_wallet_id')->get();
        self::assertSame(2, $rows->count());
        self::assertSame(['approved', 'pending'], $rows->pluck('status')->all());
        self::assertSame([9801, 9802], $rows->pluck('source_wallet_id')->all());
        self::assertSame('REF-B', $rows[1]->payment_reference);
        self::assertSame(40.0, (float) $this->db->getConnection()->table('users')->where('id', 980)->value('balance'));
        self::assertSame(0, (int) $this->db->getConnection()->table('wallet_transactions')->count());
    }

    public function testApiOfflineRechargeStoresDirectPrivateReceiptAndReplaysIdempotently(): void
    {
        $this->actor(11, 'customer');
        $customer = $this->request->user();
        (require base_path('database/migrations/2026_12_02_100000_add_offline_wallet_request_fields.php'))->up();
        $validation = $this->app->make(\Illuminate\Contracts\Validation\Factory::class);
        Request::macro('validate', function (array $rules) use ($validation) { return $validation->make($this->all(), $rules)->validate(); });
        $source = new class {
            public array $files = ['uploads/all/receipt.pdf' => 'receipt body'];
            public function exists(string $path): bool { return isset($this->files[$path]); }
            public function get(string $path): string { return $this->files[$path]; }
        };
        $private = new class {
            public array $files = [];
            public function put(string $path, string $contents): bool { $this->files[$path] = $contents; return true; }
            public function delete(string $path): bool { unset($this->files[$path]); return true; }
        };
        Storage::swap(new class($source, $private) {
            public function __construct(private object $source, private object $private) {}
            public function disk(string $name): object { return $name === 'support_private' ? $this->private : $this->source; }
        });
        $this->app->make('config')->set('filesystems.default', 'uploads');
        $makeRequest = static function (array $payload, string $key, UploadedFile $receipt) use ($customer): Request {
            $request = Request::create('/api/v2/wallet/offline-recharge', 'POST', $payload, [], ['payment_receipt' => $receipt]);
            $request->headers->set('Idempotency-Key', $key);
            $request->setUserResolver(fn () => $customer);
            return $request;
        };
        $controller = new ApiWalletController();
        $payload = ['amount' => '250.5', 'payment_option' => 'bank', 'trx_id' => 'BANK-001'];
        $receipt = $this->makeReceiptUpload('receipt body');
        $first = $controller->offline_recharge($makeRequest($payload, 'deposit-key-0001', $receipt));
        self::assertSame(201, $first->getStatusCode());
        self::assertSame('false', $first->headers->get('Idempotent-Replay'));
        self::assertSame('250.50', number_format((float) $this->db->getConnection()->table('customer_wallet_deposit_requests')->value('amount'), 2, '.', ''));
        self::assertSame('pending', $this->db->getConnection()->table('customer_wallet_deposit_requests')->value('status'));
        self::assertSame(1, count($private->files));
        self::assertSame(0, (int) $this->db->getConnection()->table('wallet_transactions')->count());

        $replay = $controller->offline_recharge($makeRequest($payload, 'deposit-key-0001', $this->makeReceiptUpload('receipt body')));
        self::assertSame(200, $replay->getStatusCode());
        self::assertSame('true', $replay->headers->get('Idempotent-Replay'));
        self::assertSame(1, count($private->files));
        try {
            $controller->offline_recharge($makeRequest(array_merge($payload, ['amount' => '251']), 'deposit-key-0001', $this->makeReceiptUpload('receipt body')));
            self::fail('A reused idempotency key accepted a changed payload.');
        } catch (HttpException $exception) { self::assertSame(409, $exception->getStatusCode()); }
        try {
            $controller->offline_recharge($makeRequest($payload, 'deposit-key-0001', $this->makeReceiptUpload('different receipt body')));
            self::fail('A reused idempotency key accepted a different receipt.');
        } catch (HttpException $exception) { self::assertSame(409, $exception->getStatusCode()); }
        try {
            $controller->offline_recharge($makeRequest($payload, 'deposit-key-0002', $this->makeReceiptUpload('malware.exe', 'receipt.exe')));
            self::fail('An unsupported receipt type was accepted.');
        } catch (\Illuminate\Validation\ValidationException $exception) { self::assertArrayHasKey('payment_receipt', $exception->errors()); }
        self::assertSame(1, (int) $this->db->getConnection()->table('customer_wallet_deposit_requests')->count());
    }

    private function makeReceiptUpload(string $contents, string $name = 'receipt.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    public function testWalletCancellationRefundUsesCanonicalLedgerAndIsExactlyOnce(): void
    {
        $this->db->getConnection()->table('users')->insert(['id' => 970, 'name' => 'Refund customer', 'balance' => '10.00']);
        $this->db->getConnection()->table('wallets')->insert(['id' => 9701, 'user_id' => 970, 'amount' => '10.00', 'offline_payment' => 0, 'approval' => 1]);
        $order = (new \App\Models\Order())->setRawAttributes([
            'id' => 9702, 'user_id' => 970, 'grand_total' => '25.00', 'payment_type' => 'wallet', 'payment_status' => 'paid',
        ]);
        $actor = $this->approvalActor([]);
        $refunds = new WalletOrderRefund();
        self::assertTrue($refunds->refundIfWalletPaid($order, $actor));
        self::assertTrue($refunds->refundIfWalletPaid($order, $actor));
        self::assertSame('35.00', number_format((float) $this->db->getConnection()->table('wallets')->where('id', 9701)->value('amount'), 2, '.', ''));
        self::assertSame(1, (int) $this->db->getConnection()->table('wallet_transactions')->where('source', 'order_cancel_refund:9702')->count());
        $order->payment_status = 'unpaid';
        self::assertTrue($refunds->refundIfWalletPaid($order, $actor));
        self::assertSame(1, (int) $this->db->getConnection()->table('wallet_transactions')->where('source', 'order_cancel_refund:9702')->count());
    }

    public function testOfflineApprovalPermissionsAreSeededIdempotentlyForRoleAssignment(): void
    {
        $this->app->make('config')->set('permission', require base_path('vendor/spatie/laravel-permission/config/permission.php'));
        $this->app->make('config')->set('auth.defaults.guard', 'web');
        $this->app->make('config')->set('auth.guards.web.provider', 'users');
        $this->app->make('config')->set('auth.providers.users.model', User::class);
        $this->app->make('config')->set('cache.default', 'array');
        $this->app->make('config')->set('cache.stores.array', ['driver' => 'array', 'serialize' => false]);
        $this->app->instance('cache', new \Illuminate\Cache\CacheManager($this->app));
        require_once base_path('database/seeds/DatabaseSeeder.php');
        $seeder = new \DatabaseSeeder();
        $seeder->run();
        $seeder->run();

        $permissions = $this->db->getConnection()->table('permissions')->orderBy('name')->get();
        self::assertSame([
            'approve_offline_customer_package_payments',
            'approve_offline_wallet_recharges',
            'assign_delivery_boy_for_orders',
            'process_customer_refunds',
            'review_customer_refunds',
            'review_seller_kyc',
            'update_order_delivery_status',
            'update_order_payment_status',
            'view_all_offline_wallet_recharges',
            'view_customer_refunds',
            'view_seller_kyc',
        ], $permissions->pluck('name')->all());
        self::assertSame(['wallet', 'orders', 'refunds', 'seller'], $permissions->pluck('section')->unique()->values()->all());
        self::assertSame(['web'], $permissions->pluck('guard_name')->unique()->values()->all());

        $financeManager = \Spatie\Permission\Models\Role::findByName('finance_manager', 'web');
        self::assertTrue($financeManager->hasPermissionTo('update_order_payment_status'));
        self::assertSame(['update_order_payment_status'], $financeManager->permissions->pluck('name')->all());

        $operationsManager = \Spatie\Permission\Models\Role::findByName('order_operations_manager', 'web');
        self::assertSame(['assign_delivery_boy_for_orders', 'update_order_delivery_status'], $operationsManager->permissions->sortBy('name')->pluck('name')->values()->all());

        $role = \Spatie\Permission\Models\Role::create(['name' => 'Wallet Finance Reviewer', 'guard_name' => 'web']);
        $permission = \Spatie\Permission\Models\Permission::findByName('approve_offline_wallet_recharges', 'web');
        $role->givePermissionTo($permission);
        $this->db->getConnection()->table('users')->insert(['id' => 991, 'name' => 'Finance staff']);
        $staff = User::query()->findOrFail(991);
        $staff->assignRole($role);
        self::assertTrue($staff->hasPermissionTo('approve_offline_wallet_recharges'));
        self::assertFalse($staff->hasPermissionTo('view_all_offline_wallet_recharges'));

        $kycRole = \Spatie\Permission\Models\Role::create(['name' => 'KYC Reviewer', 'guard_name' => 'web']);
        $kycRole->givePermissionTo([
            \Spatie\Permission\Models\Permission::findByName('view_seller_kyc', 'web'),
            \Spatie\Permission\Models\Permission::findByName('review_seller_kyc', 'web'),
        ]);
        $this->db->getConnection()->table('users')->insert(['id' => 992, 'name' => 'KYC reviewer']);
        $kycStaff = User::query()->findOrFail(992);
        $kycStaff->assignRole($kycRole);
        self::assertTrue($kycStaff->hasPermissionTo('view_seller_kyc'));
        self::assertTrue($kycStaff->hasPermissionTo('review_seller_kyc'));

        $kycViewerRole = \Spatie\Permission\Models\Role::create(['name' => 'KYC Viewer', 'guard_name' => 'web']);
        $kycViewerRole->givePermissionTo(\Spatie\Permission\Models\Permission::findByName('view_seller_kyc', 'web'));
        $this->db->getConnection()->table('users')->insert(['id' => 993, 'name' => 'KYC viewer']);
        $kycViewer = User::query()->findOrFail(993);
        $kycViewer->assignRole($kycViewerRole);
        self::assertTrue($kycViewer->hasPermissionTo('view_seller_kyc'));
        self::assertFalse($kycViewer->hasPermissionTo('review_seller_kyc'));

        $refundRole = \Spatie\Permission\Models\Role::create(['name' => 'Refund Case Reviewer', 'guard_name' => 'web']);
        $refundRole->givePermissionTo([
            \Spatie\Permission\Models\Permission::findByName('view_customer_refunds', 'web'),
            \Spatie\Permission\Models\Permission::findByName('review_customer_refunds', 'web'),
        ]);
        $this->db->getConnection()->table('users')->insert(['id' => 994, 'name' => 'Refund reviewer']);
        $refundReviewer = User::query()->findOrFail(994);
        $refundReviewer->assignRole($refundRole);
        self::assertTrue($refundReviewer->hasPermissionTo('view_customer_refunds'));
        self::assertTrue($refundReviewer->hasPermissionTo('review_customer_refunds'));
        self::assertFalse($refundReviewer->hasPermissionTo('process_customer_refunds'));
    }

    private function seedApprovalFixtures(): void
    {
        $connection = $this->db->getConnection();
        $connection->table('users')->insert(['id' => 501, 'name' => 'Recharge owner', 'balance' => 10]);
        $connection->table('users')->insert(['id' => 502, 'name' => 'Package owner', 'balance' => 0, 'remaining_uploads' => 4]);
        $connection->table('wallets')->insert(['id' => 601, 'user_id' => 501, 'amount' => 25, 'approval' => 0, 'offline_payment' => 1]);
        $connection->table('wallets')->insert(['id' => 602, 'user_id' => 501, 'amount' => 10, 'approval' => 1, 'offline_payment' => 0]);
        $connection->table('customer_wallet_deposit_requests')->insert(['id' => 601, 'user_id' => 501, 'amount' => 25, 'status' => 'pending']);
        $connection->table('customer_packages')->insert(['id' => 801, 'product_upload' => 5]);
        $connection->table('customer_package_payments')->insert(['id' => 701, 'user_id' => 502, 'customer_package_id' => 801, 'offline_payment' => 1, 'approval' => 0]);
    }

    private function approvalActor(array $permissions): object
    {
        $actor = \Mockery::mock(User::class)->makePartial();
        $actor->setRawAttributes(['id' => 900, 'user_type' => 'admin']);
        $actor->shouldReceive('getAuthIdentifier')->andReturn(900);
        $actor->shouldReceive('can')->andReturnUsing(fn (string $permission) => in_array($permission, $permissions, true));
        return $actor;
    }

    private function offlinePaymentRouter(): Router
    {
        $router = new Router(new Dispatcher($this->app), $this->app);
        $router->aliasMiddleware('permission', IsolatedApprovalPermissionMiddleware::class);
        $this->app->instance('router', $router);
        \Illuminate\Support\Facades\Route::clearResolvedInstance('router');
        require base_path('routes/offline_payment.php');
        return $router;
    }

    private function dispatchOfflineRequest(Router $router, Request $request)
    {
        $this->app->instance('request', $request);
        return $router->dispatch($request);
    }

    private function actor(?int $id, string $role = 'customer', float $balance = 0.00): void
    {
        $user = null;
        if ($id !== null) {
            $user = (new User())->setRawAttributes([
                'id' => $id,
                'name' => 'User ' . $id,
                'user_type' => $role,
                'banned' => false,
            ]);
            $user->exists = true;
            $this->db->getConnection()->table('wallets')->updateOrInsert(
                ['user_id' => $id],
                ['amount' => $balance, 'approval' => 1, 'offline_payment' => 0]
            );
        }

        $this->request = Request::create('/wallet', 'GET');
        $this->request->setUserResolver(fn () => $user);
        $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);

        $guard = new class($user) {
            public function __construct(private ?User $user) {}
            public function user() { return $this->user; }
            public function id() { return $this->user?->id; }
            public function check() { return $this->user !== null; }
        };
        $authManager = new class($guard) {
            public function __construct(private $guard) {}
            public function guard($name = null) { return $this->guard; }
            public function user() { return $this->guard->user(); }
            public function id() { return $this->guard->id(); }
            public function check() { return $this->guard->check(); }
        };
        $this->app->instance('auth', $authManager);

        $routes = new RouteCollection();
        foreach ([
            'wallet.index' => ['GET', 'wallet'],
            'wallet.recharge' => ['POST', 'recharge'],
            'wallet.deposit.store' => ['POST', 'wallet-deposit-request'],
            'customer.deposit-requests' => ['GET', 'deposit-requests'],
            'customer.deposit-receipt' => ['GET', 'deposit-requests/{id}/receipt'],
        ] as $name => [$verb, $uri]) {
            $routes->add(new Route($verb, $uri, ['as' => $name, 'uses' => fn () => 'unused']));
        }
        $url = new UrlGenerator($routes, $this->request);
        $this->app->instance('url', $url);
        $this->app->instance('routes', $routes);
        $redirect = new Redirector($url);
        $redirect->setSession($this->app->make('session'));
        $this->app->instance('redirect', $redirect);
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, new ResponseFactory($this->views, $redirect));
    }
}

class IsolatedApprovalPermissionMiddleware
{
    public function handle(Request $request, \Closure $next, string $permission)
    {
        abort_unless($request->user() && $request->user()->can($permission), 403);
        return $next($request);
    }
}
