<?php

namespace Tests\Isolated;

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Seller\ConversationController as SellerConversationController;
use App\Http\Controllers\Seller\NotificationController as SellerNotificationController;
use App\Models\BusinessSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\NotificationType;
use App\Models\User;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory as ValidationFactory;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;

class RealTimeSupportMessagingTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private ViewFactory $views;
    private ConversationController $customerConversationController;
    private SellerConversationController $sellerConversationController;
    private MessageController $messageController;
    private NotificationController $customerNotificationController;
    private SellerNotificationController $sellerNotificationController;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance('encrypter', new Encrypter(str_repeat('e', 32), 'aes-256-cbc'));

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

        $session = new Store('messaging-fixture', new ArraySessionHandler(120));
        $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));

        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'mock-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);

        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->default('User');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('user_type')->default('customer');
            $t->string('avatar_original')->nullable();
            $t->boolean('banned')->default(0);
            $t->timestamps();
        });

        $schema->create('shops', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('name')->default('Store');
            $t->string('slug')->nullable();
            $t->string('logo')->nullable();
            $t->timestamps();
        });

        $schema->create('business_settings', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type');
            $t->text('value')->nullable();
            $t->timestamps();
        });

        $schema->create('conversations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('sender_id');
            $t->integer('receiver_id');
            $t->string('title');
            $t->integer('sender_viewed')->default(0);
            $t->integer('receiver_viewed')->default(0);
            $t->timestamps();
        });

        $schema->create('messages', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('conversation_id');
            $t->integer('user_id');
            $t->text('message');
            $t->timestamps();
        });

        $schema->create('notifications', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->string('type');
            $t->string('notifiable_type');
            $t->unsignedBigInteger('notifiable_id');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        $schema->create('notification_types', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type')->default('custom');
            $t->string('default_text')->nullable();
            $t->string('image')->nullable();
            $t->boolean('status')->default(1);
            $t->timestamps();
        });

        $schema->create('translations', function (Blueprint $t) {
            $t->increments('id');
            $t->string('lang');
            $t->string('lang_key');
            $t->text('lang_value');
            $t->timestamps();
        });

        $this->customerConversationController = new ConversationController();
        $this->sellerConversationController = new SellerConversationController();
        $this->messageController = new MessageController();
        $this->customerNotificationController = new NotificationController();
        $this->sellerNotificationController = new SellerNotificationController();

        $this->db->getConnection()->table('business_settings')->insert([
            ['type' => 'conversation_system', 'value' => '1'],
        ]);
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

    public function testCustomerConversationRefreshReturnsJsonMessages(): void
    {
        $this->actor(10, 'customer');

        $this->db->getConnection()->table('users')->insert([
            'id' => 20,
            'name' => 'Seller John',
            'email' => 'seller@example.com',
            'user_type' => 'seller',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('conversations')->insert([
            'id' => 1,
            'sender_id' => 10,
            'receiver_id' => 20,
            'title' => 'Inquiry regarding order #100',
            'sender_viewed' => 0,
            'receiver_viewed' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('messages')->insert([
            'id' => 1,
            'conversation_id' => 1,
            'user_id' => 10,
            'message' => 'Hello, is this item available?',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $req = Request::create('/conversations/refresh', 'POST', ['id' => encrypt(1)]);
        $req->headers->set('Accept', 'application/json');

        $response = $this->customerConversationController->refresh($req);

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertSame('success', $data['status']);
        self::assertCount(1, $data['messages']);
        self::assertSame('Hello, is this item available?', $data['messages'][0]['message']);
        self::assertTrue($data['messages'][0]['mine']);
    }

    public function testCustomerMessageStoreReturnsJsonMessage(): void
    {
        $this->actor(10, 'customer');

        $this->db->getConnection()->table('conversations')->insert([
            'id' => 2,
            'sender_id' => 10,
            'receiver_id' => 20,
            'title' => 'Product Discussion',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $req = Request::create('/messages', 'POST', [
            'conversation_id' => 2,
            'message' => 'What colors are in stock?',
        ]);
        $req->headers->set('Accept', 'application/json');

        $response = $this->messageController->store($req);

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertSame('success', $data['status']);
        self::assertSame('What colors are in stock?', $data['message']['message']);
        self::assertSame(1, $this->db->getConnection()->table('messages')->where('conversation_id', 2)->count());
        self::assertSame('0', (string) $this->db->getConnection()->table('conversations')->where('id', 2)->value('receiver_viewed'));
    }

    public function testSellerConversationRefreshReturnsJsonMessages(): void
    {
        $this->actor(20, 'seller');

        $this->db->getConnection()->table('conversations')->insert([
            'id' => 3,
            'sender_id' => 10,
            'receiver_id' => 20,
            'title' => 'Seller Chat',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->db->getConnection()->table('messages')->insert([
            'id' => 5,
            'conversation_id' => 3,
            'user_id' => 10,
            'message' => 'Can you ship tomorrow?',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $req = Request::create('/seller/conversations/refresh', 'POST', ['id' => encrypt(3)]);
        $req->headers->set('Accept', 'application/json');

        $response = $this->sellerConversationController->refresh($req);

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertSame('success', $data['status']);
        self::assertCount(1, $data['messages']);
        self::assertSame('Can you ship tomorrow?', $data['messages'][0]['message']);
        self::assertFalse($data['messages'][0]['mine']);
    }

    public function testSellerMessageStoreReturnsJsonMessage(): void
    {
        $this->actor(20, 'seller');

        $this->db->getConnection()->table('conversations')->insert([
            'id' => 4,
            'sender_id' => 10,
            'receiver_id' => 20,
            'title' => 'Store chat',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $req = Request::create('/seller/conversations/message/store', 'POST', [
            'conversation_id' => 4,
            'message' => 'Yes, order will ship first thing in the morning!',
        ]);
        $req->headers->set('Accept', 'application/json');

        $response = $this->sellerConversationController->message_store($req);

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertSame('success', $data['status']);
        self::assertSame('Yes, order will ship first thing in the morning!', $data['message']['message']);
        self::assertSame('0', (string) $this->db->getConnection()->table('conversations')->where('id', 4)->value('sender_viewed'));
    }

    public function testCustomerNotificationDrawerReturnsUnreadListAndCount(): void
    {
        $this->actor(10, 'customer');

        $this->db->getConnection()->table('notifications')->insert([
            [
                'id' => 'notif-1',
                'type' => 'App\Notifications\CustomNotification',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => 10,
                'data' => json_encode(['message' => 'Welcome to Bighouz Platform!', 'link' => '/deals']),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'notif-2',
                'type' => 'App\Notifications\CustomNotification',
                'notifiable_type' => 'App\Models\User',
                'notifiable_id' => 10,
                'data' => json_encode(['message' => 'Your parcel has shipped', 'link' => '/orders']),
                'read_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $response = $this->customerNotificationController->drawerNotifications(new Request());

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertSame(1, $data['unreadCount']);
        self::assertCount(2, $data['notifications']);
        self::assertSame('Welcome to Bighouz Platform!', $data['notifications'][0]['content']);
        self::assertFalse($data['notifications'][0]['read']);
        self::assertTrue($data['notifications'][1]['read']);
    }

    public function testCustomerMarkAllNotificationsAsRead(): void
    {
        $this->actor(10, 'customer');

        $this->db->getConnection()->table('notifications')->insert([
            'id' => 'notif-unread',
            'type' => 'App\Notifications\CustomNotification',
            'notifiable_type' => 'App\Models\User',
            'notifiable_id' => 10,
            'data' => json_encode(['message' => 'New sale']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->customerNotificationController->markAllAsRead(new Request());

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertTrue($data['success']);
        self::assertSame(0, $data['unreadCount']);
        self::assertNotNull($this->db->getConnection()->table('notifications')->where('id', 'notif-unread')->value('read_at'));
    }

    public function testSellerNotificationDrawerReturnsUnreadListAndCount(): void
    {
        $this->actor(20, 'seller');

        $this->db->getConnection()->table('notifications')->insert([
            'id' => 'seller-notif-1',
            'type' => 'App\Notifications\CustomNotification',
            'notifiable_type' => 'App\Models\User',
            'notifiable_id' => 20,
            'data' => json_encode(['message' => 'New customer placed order']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->sellerNotificationController->drawerNotifications(new Request());

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertSame(1, $data['unreadCount']);
        self::assertCount(1, $data['notifications']);
    }

    public function testSellerMarkAllNotificationsAsRead(): void
    {
        $this->actor(20, 'seller');

        $this->db->getConnection()->table('notifications')->insert([
            'id' => 'seller-notif-2',
            'type' => 'App\Notifications\CustomNotification',
            'notifiable_type' => 'App\Models\User',
            'notifiable_id' => 20,
            'data' => json_encode(['message' => 'Payout completed']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->sellerNotificationController->markAllAsRead(new Request());

        self::assertInstanceOf(JsonResponse::class, $response);
        $data = $response->getData(true);
        self::assertTrue($data['success']);
        self::assertSame(0, $data['unreadCount']);
        self::assertNotNull($this->db->getConnection()->table('notifications')->where('id', 'seller-notif-2')->value('read_at'));
    }

    private function actor(int $id, string $type): void
    {
        $this->db->getConnection()->table('users')->updateOrInsert(
            ['id' => $id],
            [
                'name' => ucfirst($type).' User',
                'email' => "{$type}{$id}@example.com",
                'phone' => '+1888777666',
                'user_type' => $type,
                'avatar_original' => null,
                'banned' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $user = User::query()->find($id);
        $this->request = Request::create('/conversations', 'GET');
        $this->request->setUserResolver(fn () => $user);
        $this->request->setLaravelSession($this->app->make('session'));
        $this->app->instance('request', $this->request);

        $guard = new class($user) {
            public function __construct(private ?User $u) {}
            public function user(): ?User { return $this->u; }
            public function id(): ?int { return $this->u?->id; }
            public function check(): bool { return $this->u !== null; }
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
            'conversations.show' => ['GET', 'conversations/show/{id}'],
            'conversations.admin_show' => ['GET', 'admin/conversations/show/{id}'],
            'conversations.refresh' => ['POST', 'conversations/refresh'],
            'seller.conversations.index' => ['GET', 'seller/conversations'],
            'seller.conversations.show' => ['GET', 'seller/conversations/show/{id}'],
            'seller.conversations.refresh' => ['POST', 'seller/conversations/refresh'],
            'seller.conversations.message_store' => ['POST', 'seller/conversations/message/store'],
            'messages.store' => ['POST', 'messages'],
            'purchase_history.details' => ['GET', 'purchase_history/details/{id}'],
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

