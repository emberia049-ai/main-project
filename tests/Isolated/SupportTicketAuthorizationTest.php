<?php

namespace Tests\Isolated;

use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\Seller\SupportTicketController as SellerController;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\SupportTicketAccess;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Encryption\Encrypter;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\FileViewFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SupportTicketAuthorizationTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private Request $request;
    private object $views;
    private object $customer;
    private object $seller;
    private array $loaded = [];

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale'=>'en']]));
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->app->instance('encrypter', new Encrypter(str_repeat('t', 32), 'aes-256-cbc'));
        $this->db = new Capsule($this->app); $this->db->addConnection(['driver'=>'sqlite','database'=>':memory:','prefix'=>'']);
        $this->db->setEventDispatcher(new \Illuminate\Events\Dispatcher($this->app)); $this->db->bootEloquent();
        $this->app->instance('db', $this->db->getDatabaseManager());
        $this->app->bind('db.schema',fn ()=>$this->db->getConnection()->getSchemaBuilder());
        $trans = new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(), 'en');
        $this->app->instance('translator', $trans);
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class, new \Illuminate\Validation\Factory($trans, $this->app));
        \Illuminate\Support\Facades\Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        $session = new Store('support-fixture', new ArraySessionHandler(120)); $this->app->instance('session', $session);
        $this->app->instance('flash', new \Laracasts\Flash\FlashNotifier(new \Laracasts\Flash\LaravelSessionStore($session)));
        $this->views = new class(new EngineResolver(), new FileViewFinder(new Filesystem(), [resource_path('views')]), new Dispatcher($this->app)) extends ViewFactory {
            public array $calls = [];
            public function make($view, $data = [], $mergeData = [])
            {
                $this->calls[] = compact('view', 'data');
                return new class implements \Illuminate\Contracts\View\View {
                    public function render(): string { return 'support-view'; }
                    public function name(): string { return 'mock'; }
                    public function with($key, $value = null) { return $this; }
                    public function getData(): array { return []; }
                    public function getStatusCode(): int { return 200; }
                };
            }
        };
        $this->app->instance('view', $this->views);
        $schema = $this->db->getConnection()->getSchemaBuilder();
        $schema->create('tickets', function (Blueprint $t) {
            $t->increments('id'); $t->integer('user_id'); $t->string('code'); $t->string('subject'); $t->text('details');
            $t->text('files')->nullable(); $t->string('status')->default('pending'); $t->boolean('viewed')->default(0); $t->boolean('client_viewed')->default(0); $t->timestamps();
        });
        $schema->create('ticket_replies', function (Blueprint $t) { $t->increments('id'); $t->integer('ticket_id'); $t->integer('user_id'); $t->text('reply'); $t->text('files')->nullable(); $t->timestamps(); });
        $schema->create('uploads', function (Blueprint $t) { $t->integer('id')->primary(); $t->integer('user_id'); $t->softDeletes(); });
        $schema->create('users', function (Blueprint $t) { $t->integer('id')->primary(); $t->string('name')->default('User'); $t->string('user_type')->default('seller'); $t->string('seller_type')->nullable(); $t->boolean('banned')->default(0); });
        foreach ([11, 22, 33, 44, 90] as $uid) {
            $this->table('users')->insert(['id' => $uid, 'name' => 'User '.$uid, 'user_type' => 'seller']);
        }
        $schema->create('translations', function (Blueprint $t) { $t->increments('id'); $t->string('lang'); $t->string('lang_key'); $t->text('lang_value'); $t->timestamps(); });
        foreach ([[101,11],[201,22],[301,33],[401,44]] as [$id,$owner]) {
            $this->table('tickets')->insert(['id'=>$id,'user_id'=>$owner,'code'=>'T-'.$id,'subject'=>'Private '.$id,'details'=>'Details '.$id,'status'=>'open','viewed'=>1,'client_viewed'=>0]);
            $this->table('ticket_replies')->insert(['ticket_id'=>$id,'user_id'=>$owner,'reply'=>'History '.$id]);
        }
        foreach ([[501,11],[502,22],[503,33],[504,44],[505,90]] as [$id,$owner]) { $this->table('uploads')->insert(['id'=>$id,'user_id'=>$owner]); }
        $this->customer = new class extends SupportTicketController {
            public int $mail = 0;
            public function send_support_mail_to_admin($ticket) { $this->mail++; }
            public function send_support_reply_email_to_user($ticket, $reply) { if (app('db')->connection()->transactionLevel() !== 0) { throw new \RuntimeException('Mail inside transaction'); } $this->mail++; }
        };
        $this->seller = new class extends SellerController {
            public int $mail = 0;
            public function send_support_mail_to_admin($ticket) { $this->mail++; }
        };
        Ticket::retrieved(function ($row) { $this->loaded[] = 'ticket:'.$row->id; });
        TicketReply::retrieved(function ($row) { $this->loaded[] = 'reply:'.$row->ticket_id; });
        $this->actor(11);
    }

    protected function tearDown(): void
    {
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher(); $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances(); Facade::setFacadeApplication(null); $this->app->flush(); Application::setInstance(null);
    }

    public static function selfActions(): array { return [['customer-show',11,'customer',201],['customer-reply',11,'customer',201],['seller-show',33,'seller',401],['seller-reply',33,'seller',401]]; }
    /** @dataProvider selfActions */
    public function testOtherAccountDeniedBeforePrivateHydrationValidationAndMutation(string $action, int $owner, string $role, int $foreign): void
    {
        $this->actor($owner,$role); $this->request->merge(['reply'=>null]); $before=$this->snapshot();
        try { $this->invoke($action,$foreign); self::fail('Foreign support ticket accepted'); }
        catch (ModelNotFoundException $e) { self::assertSame(Ticket::class,$e->getModel()); }
        self::assertSame([], $this->loaded); self::assertSame([], $this->views->calls); self::assertEquals($before,$this->snapshot());
        self::assertSame(0,$this->customer->mail+$this->seller->mail);
    }

    /** @dataProvider selfActions */
    public function testGuestBannedAndWrongRoleDeniedBeforeQueries(string $action, int $owner, string $role, int $foreign): void
    {
        foreach ([[null,$role,false],[$owner,$role,true],[$owner,'staff',false]] as [$id,$actorRole,$banned]) {
            $this->actor($id,$actorRole,[],$banned); $db=$this->db->getConnection(); $db->enableQueryLog(); $db->flushQueryLog();
            $this->deny(fn ()=>$this->invoke($action,$foreign),403); self::assertSame([], $db->getQueryLog());
        }
    }

    public static function validOwners(): array { return [['customer-show',11,'customer',101],['seller-show',33,'seller',301]]; }
    /** @dataProvider validOwners */
    public function testOwnerReadsOnlyOwnTicketRepliesAndMarksOwnViewed(string $action,int $owner,string $role,int $id): void
    {
        $this->actor($owner,$role); $res = $this->invoke($action,$id);
        if ($res instanceof \Inertia\Response) {
            $ref = new \ReflectionProperty($res, 'props');
            $props = $ref->getValue($res);
            self::assertSame($id, $props['ticket']['id']);
        } else {
            self::assertSame(200, $res->getStatusCode());
            self::assertSame($id, $this->views->calls[0]['data']['ticket']->id);
        }
        self::assertSame(0,(int)$this->table('tickets')->find(201)->client_viewed);
    }

    public static function ownerReplies(): array { return [['customer-reply',11,'customer',101,501],['seller-reply',33,'seller',301,503]]; }
    /** @dataProvider ownerReplies */
    public function testReplyAuthorAndTicketStatusComeFromAuthorizedServerState(string $action,int $owner,string $role,int $id,int $file): void
    {
        $this->actor($owner,$role); $this->request->merge(['user_id'=>90,'status'=>'solved']);
        self::assertSame(302,$this->invoke($action,$id)->getStatusCode());
        $row=$this->table('ticket_replies')->orderByDesc('id')->first();
        self::assertSame($owner,(int)$row->user_id); self::assertSame($id,(int)$row->ticket_id); self::assertNull($row->files);
        $ticket=$this->table('tickets')->find($id); self::assertSame('pending',$ticket->status); self::assertSame(0,(int)$ticket->viewed);
        self::assertSame(1,(int)$this->table('tickets')->find(201)->viewed);
    }

    public function testLegacyPublicAttachmentIdsCannotBeSubmittedAsPrivateSupportEvidence(): void
    {
        foreach (['502','99999','501,502'] as $files) {
            $this->request->merge(['attachments'=>$files]); $before=$this->snapshot();
            $this->deny(fn ()=>$this->invoke('customer-reply',101),409); self::assertEquals($before,$this->snapshot());
        }
        $this->table('uploads')->where('id',501)->update(['deleted_at'=>now()]); $this->request->merge(['attachments'=>'501']);
        $this->deny(fn ()=>$this->invoke('customer-reply',101),409);
    }

    public static function badCiphertexts(): array { return [['bad-ciphertext'],[null],[[]],['encrypted-array'],['encrypted-zero'],['encrypted-decimal'],['encrypted-missing']]; }
    /** @dataProvider badCiphertexts */
    public function testMalformedOrMissingTicketIdsDoNotMutateOrRender($id): void
    {
        $id=match($id) { 'encrypted-array'=>encrypt([101]),'encrypted-zero'=>encrypt(0),'encrypted-decimal'=>encrypt('101.1'),'encrypted-missing'=>encrypt(9999),default=>$id };
        $before=$this->snapshot();
        try { $this->customer->show($id); self::fail('Invalid ticket identifier accepted'); }
        catch (ModelNotFoundException $e) { self::assertSame(Ticket::class,$e->getModel()); }
        catch (HttpException $e) { self::assertSame(404,$e->getStatusCode()); }
        self::assertSame([], $this->loaded); self::assertEquals($before,$this->snapshot());
    }

    public function testStaffViewAndReplyPermissionsAreEnforcedInDirectControllerCalls(): void
    {
        foreach ([[90,'staff',[]],[90,'admin',[]],[11,'customer',['view_all_support_tickets','reply_to_support_tickets']],[33,'seller',['view_all_support_tickets','reply_to_support_tickets']]] as [$id,$role,$grants]) {
            $this->actor($id,$role,$grants); $db=$this->db->getConnection(); $db->enableQueryLog(); $db->flushQueryLog();
            $this->deny(fn ()=>$this->customer->admin_show(encrypt(201)),403);
            $this->deny(fn ()=>$this->customer->admin_index($this->request),403);
            $this->deny(fn ()=>$this->invoke('staff-reply',201),403); self::assertSame([], $db->getQueryLog());
        }
        $this->actor(90,'staff',['view_all_support_tickets']);
        self::assertSame(200,$this->customer->admin_show(encrypt(201))->getStatusCode());
        $this->deny(fn ()=>$this->invoke('staff-reply',201),403);
    }

    public function testAuthorizedStaffCanReplyWithValidatedStatusAndOwnIdentity(): void
    {
        $this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']);
        $this->request->merge(['status'=>'solved','user_id'=>11]);
        self::assertSame(302,$this->invoke('staff-reply',201)->getStatusCode());
        $row=$this->table('ticket_replies')->orderByDesc('id')->first(); self::assertSame(90,(int)$row->user_id);
        self::assertSame('solved',$this->table('tickets')->find(201)->status); self::assertSame(0,(int)$this->table('tickets')->find(201)->client_viewed);
        self::assertSame(1,$this->customer->mail);
        $this->request->merge(['status'=>'arbitrary-state']); $before=$this->snapshot();
        try { $this->invoke('staff-reply',201); self::fail('Unrecognized status accepted'); }
        catch (\Illuminate\Validation\ValidationException $e) { self::assertArrayHasKey('status',$e->errors()); }
        self::assertEquals($before,$this->snapshot());
    }

    public static function writes(): array { return [['customer-reply',11,'customer',101],['seller-reply',33,'seller',301],['staff-reply',90,'staff',201]]; }
    /** @dataProvider writes */
    public function testFailedReplyOrTicketSaveRollsBackBothRows(string $action,int $owner,string $role,int $id): void
    {
        $this->actor($owner,$role,['view_all_support_tickets','reply_to_support_tickets']);
        $this->request->merge(['status'=>'solved']);
        foreach (['ticket_replies'=>'INSERT','tickets'=>'UPDATE'] as $table=>$operation) {
            $before=$this->snapshot();
            $this->db->getConnection()->statement("CREATE TRIGGER fail_support BEFORE $operation ON $table BEGIN SELECT RAISE(ABORT, 'support fixture failure'); END");
            try { $this->invoke($action,$id); self::fail('Injected failure ignored'); }
            catch (\Illuminate\Database\QueryException $e) { self::assertStringContainsString('support fixture failure',$e->getMessage()); }
            self::assertEquals($before,$this->snapshot()); self::assertSame(0,$this->customer->mail+$this->seller->mail);
            self::assertSame(0,$this->db->getConnection()->transactionLevel()); $this->db->getConnection()->statement('DROP TRIGGER fail_support');
        }
    }

    public function testListsAndCreationUseAuthenticatedOwnerAndIgnoreBodyIdentity(): void
    {
        foreach ([[11,'customer',$this->customer,101,501],[33,'seller',$this->seller,301,503]] as [$id,$role,$controller,$ticketId,$file]) {
            $this->actor($id,$role); $this->views->calls=[]; $res = $controller->index();
            if ($res instanceof \Inertia\Response) {
                $ref = new \ReflectionProperty($res, 'props');
                $props = $ref->getValue($res);
                $items = is_array($props['tickets']) ? $props['tickets'] : $props['tickets']->items();
                self::assertSame([$ticketId], array_column($items, 'id'));
            } else {
                self::assertSame([$ticketId],$this->views->calls[0]['data']['tickets']->pluck('id')->all());
            }
            $this->request->merge(['subject'=>'New issue','details'=>'Details','user_id'=>22]);
            self::assertSame(302,$controller->store($this->request)->getStatusCode());
            $new=$this->table('tickets')->orderByDesc('id')->first(); self::assertSame($id,(int)$new->user_id); self::assertSame('pending',$new->status);
            self::assertSame(1,$controller->mail);
        }
    }

    public function testEquivalentCustomerRouteEnforcesOwnershipBeforeViewedUpdate(): void
    {
        $router=$this->app->make('router'); $router->get('support_ticket/{id}',[SupportTicketController::class,'show']);
        foreach ([101=>true,201=>false] as $id=>$allowed) {
            $request=Request::create('/support_ticket/'.encrypt($id),'GET'); $user=$this->request->user(); $request->setUserResolver(fn ()=>$user); $this->app->instance('request',$request);
            if ($allowed) { self::assertSame(200,$router->dispatch($request)->getStatusCode()); }
            else { try { $router->dispatch($request); self::fail('Routed foreign ticket accepted'); } catch (ModelNotFoundException $e) { self::assertSame(Ticket::class,$e->getModel()); } }
        }
        self::assertSame(0,(int)$this->table('tickets')->find(201)->client_viewed);
    }

    private function actor(?int $id,string $role='customer',array $grants=[],bool $banned=false): void
    {
        $user=$id===null?null:(new class extends User {
            public array $grants=[];
            public function can($abilities,$arguments=[]): bool { return in_array($abilities,$this->grants,true); }
        })->setRawAttributes(['id'=>$id,'user_type'=>$role,'banned'=>$banned]);
        if ($user) { $user->grants=$grants; }
        $this->request=Request::create('/support_ticket/reply','POST',['reply'=>'New reply','status'=>'open','user_id'=>22]);
        $this->request->setUserResolver(fn ()=>$user); $this->request->headers->set('referer','http://localhost/support_ticket'); $this->app->instance('request',$this->request); \Illuminate\Pagination\PaginationState::resolveUsing($this->app);
        $routes=new RouteCollection();
        foreach ([
            'support_ticket.index' => ['GET', 'support_ticket'],
            'support_ticket.show' => ['GET', 'support_ticket/{id}'],
            'support_ticket.store' => ['POST', 'support_ticket'],
            'support_ticket.seller_store' => ['POST', 'support_ticket/reply'],
            'support_attachments.download' => ['GET', 'support-files/{ticket}/{attachment}'],
            'seller.support_ticket.index' => ['GET', 'seller/support_ticket'],
            'seller.support_ticket.show' => ['GET', 'seller/support_ticket/show/{id}'],
            'seller.support_ticket.store' => ['POST', 'seller/support_ticket/store'],
            'seller.support_ticket.reply_store' => ['POST', 'seller/support_ticket/reply'],
            'seller.dashboard' => ['GET', 'seller/dashboard'],
            'seller.market' => ['GET', 'seller/market'],
            'seller.products' => ['GET', 'seller/products'],
            'seller.imported_products' => ['GET', 'seller/imported-products'],
            'seller.orders.index' => ['GET', 'seller/orders'],
            'seller.shop.index' => ['GET', 'seller/shop'],
            'logout' => ['POST', 'logout'],
        ] as $name => [$verb, $uri]) { $routes->add(new Route($verb, $uri, ['as' => $name, 'uses' => fn () => 'unused'])); }
        $url = new UrlGenerator($routes,$this->request);
        $this->app->instance('url', $url);
        $this->app->instance('routes', $routes);
        $redirect=new Redirector($url); $redirect->setSession($this->app->make('session')); $this->app->instance('redirect',$redirect);
    }
    private function invoke(string $action,int $id)
    {
        $this->request->merge(['ticket_id'=>$id]);
        return match($action) { 'customer-show'=>$this->customer->show(encrypt($id)),'seller-show'=>$this->seller->show(encrypt($id)),
            'customer-reply'=>$this->customer->seller_store($this->request),'seller-reply'=>$this->seller->ticket_reply_store($this->request),'staff-reply'=>$this->customer->admin_store($this->request) };
    }
    private function table(string $name) { return $this->db->getConnection()->table($name); }
    private function snapshot(): array { return [$this->table('tickets')->orderBy('id')->get()->all(),$this->table('ticket_replies')->orderBy('id')->get()->all()]; }
    private function deny(callable $call,int $status): void { try { $call(); self::fail('Unauthorized operation accepted'); } catch (HttpException $e) { self::assertSame($status,$e->getStatusCode()); } }
}
