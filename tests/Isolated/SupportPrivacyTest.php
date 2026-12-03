<?php

namespace Tests\Isolated;

use App\Models\SupportAttachment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SupportAttachments;
use App\Services\SupportRichText;
use App\Services\SupportTicketAccess;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SupportPrivacyTest extends TestCase
{
    private Application $app;
    private Capsule $db;
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/bighouz-support-private-'.bin2hex(random_bytes(8));
        $this->app = new Application(dirname(__DIR__,2));
        $this->app->instance('config',new Repository(['app'=>['locale'=>'en'],'filesystems'=>['disks'=>['support_private'=>['driver'=>'local','root'=>$this->root,'visibility'=>'private','throw'=>true]]]]));
        Facade::clearResolvedInstances(); Facade::setFacadeApplication($this->app);
        $this->app->instance('filesystem',new \Illuminate\Filesystem\FilesystemManager($this->app));
        $this->app->instance(\Illuminate\Contracts\Validation\Factory::class,new \Illuminate\Validation\Factory(new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader(),'en'),$this->app));
        $this->db = new Capsule($this->app); $this->db->addConnection(['driver'=>'sqlite','database'=>':memory:','prefix'=>'']); $this->db->bootEloquent();
        $this->app->instance('db',$this->db->getDatabaseManager()); $this->app->bind('db.schema',fn ()=>$this->db->getConnection()->getSchemaBuilder());
        $schema=$this->db->getConnection()->getSchemaBuilder();
        $schema->create('tickets',function(Blueprint $t) { $t->increments('id'); $t->integer('user_id'); $t->string('code'); $t->string('subject'); $t->text('details'); $t->text('files')->nullable(); $t->string('status'); $t->boolean('viewed'); $t->boolean('client_viewed'); $t->timestamps(); });
        $schema->create('ticket_replies',function(Blueprint $t) { $t->increments('id'); $t->integer('ticket_id'); $t->integer('user_id'); $t->text('reply'); $t->text('files')->nullable(); $t->timestamps(); });
        (require dirname(__DIR__,2).'/database/migrations/2026_10_25_150000_create_private_support_attachments.php')->up();
        (require dirname(__DIR__,2).'/database/migrations/2026_10_25_151000_create_support_case_progress.php')->up();
        $schema->create('users',function(Blueprint $t) { $t->integer('id')->primary(); $t->string('name'); $t->string('user_type'); $t->boolean('banned')->default(0); $t->integer('avatar_original')->nullable(); });
        foreach ([[11,'customer',0],[22,'customer',0],[33,'seller',0],[90,'staff',0],[91,'staff',0],[92,'staff',1]] as [$id,$role,$banned]) { $this->table('users')->insert(['id'=>$id,'name'=>'Synthetic '.$id,'user_type'=>$role,'banned'=>$banned]); }
        $gate=new \Illuminate\Auth\Access\Gate($this->app,fn ()=>$this->app->make('request')->user());
        foreach (['view_all_support_tickets','reply_to_support_tickets'] as $ability) { $gate->define($ability,fn($user)=>in_array((int)$user->id,[90,91],true)); }
        $this->app->instance(\Illuminate\Contracts\Auth\Access\Gate::class,$gate);
        foreach ([[101,11],[201,22],[301,33]] as [$id,$owner]) { $this->table('tickets')->insert(['id'=>$id,'user_id'=>$owner,'code'=>'T'.$id,'subject'=>'Issue','details'=>'Details','status'=>'open','viewed'=>1,'client_viewed'=>0]); }
    }
    protected function tearDown(): void
    {
        if (is_dir($this->root)) {
            if (dirname(realpath($this->root)) !== realpath(sys_get_temp_dir()) || !str_starts_with(basename($this->root),'bighouz-support-private-')) { throw new \RuntimeException('Unsafe fixture cleanup'); }
            (new \Illuminate\Filesystem\Filesystem())->deleteDirectory($this->root);
            self::assertDirectoryDoesNotExist($this->root);
        }
        Model::clearBootedModels(); Model::unsetConnectionResolver(); Model::unsetEventDispatcher(); $this->db->getDatabaseManager()->purge();
        Facade::clearResolvedInstances(); Facade::setFacadeApplication(null); $this->app->flush(); Application::setInstance(null);
    }

    public static function attackHtml(): array
    {
        return [['<script>alert(1)</script><b>Safe</b>'],['<img src="https://tracker.invalid/x" onerror="alert(1)">'],['<svg/onload=alert(1)>'],['<math><mtext><img src=x onerror=alert(1)></mtext></math>'],['<a href="jav&#x61;script:alert(1)">Click</a>'],['<iframe srcdoc="<script>alert(1)</script>"></iframe>'],['<p style="background:url(https://tracker.invalid)">Text</p>'],['<form action="https://attacker.invalid"><input name=x></form>'],['<object data="data:text/html,evil"></object>'],['<b onclick=alert(1)>Safe</b><style>body{display:none}</style>']];
    }
    /** @dataProvider attackHtml */
    public function testRichTextDropsActiveMarkupAttributesAndTrackingResources(string $input): void
    {
        $html=(string)(new SupportRichText())->render($input);
        $dom=new \DOMDocument(); @$dom->loadHTML('<html><body>'.$html.'</body></html>');
        foreach ((new \DOMXPath($dom))->query('//body//*') as $element) {
            self::assertContains(strtolower($element->nodeName),['p','br','b','strong','i','em','u','ul','ol','li','blockquote']);
            self::assertSame(0,$element->attributes->length);
        }
        self::assertStringNotContainsString('tracker.invalid',$html); self::assertStringNotContainsString('javascript:',$html);
    }
    public function testFormattingSurvivesAndNewMessagesAreSanitizedBeforePersistence(): void
    {
        $input='<p><strong>Hello</strong><br><em>Thanks</em></p><ul><li>Item</li></ul>';
        self::assertSame(str_replace('<br>','<br />',$input),(new SupportRichText())->clean($input));
        $reply=(new SupportTicketAccess())->reply($this->actor(11),'customer',['ticket_id'=>101,'reply'=>'<b>Safe</b><img src=x onerror=alert(1)>']);
        self::assertSame('<b>Safe</b>',$reply->reply);
        $this->deny(fn ()=>(new SupportTicketAccess())->reply($this->actor(11),'customer',['ticket_id'=>101,'reply'=>'<script>alert(1)</script>']),422);
    }
    public function testPrivateReplyFilesHaveNoPublicUploadRecordAndOwnerCanDownload(): void
    {
        $reply=$this->replyWithFile(); $item=SupportAttachment::firstOrFail();
        self::assertSame(101,(int)$item->ticket_id); self::assertSame($reply->id,(int)$item->ticket_reply_id); self::assertSame(11,(int)$item->user_id);
        self::assertMatchesRegularExpression('/^attachments\/[a-f0-9]{48}$/D',$item->storage_key);
        self::assertNull($reply->files); self::assertArrayNotHasKey('storage_key',$item->toArray());
        $response=$this->download($this->actor(11),101,$item->id);
        self::assertSame('private bytes',file_get_contents($response->getFile()->getPathname()));
        self::assertStringContainsString('attachment;',$response->headers->get('Content-Disposition'));
        self::assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        self::assertSame('nosniff',$response->headers->get('X-Content-Type-Options'));
        self::assertSame('application/octet-stream',$response->headers->get('Content-Type'));
    }
    public function testForeignTicketAndCrossTicketAttachmentIdsCannotBeDownloaded(): void
    {
        $this->replyWithFile(); $id=SupportAttachment::firstOrFail()->id;
        foreach ([[$this->actor(22),101,$id],[$this->actor(11),201,$id],[$this->actor(33,'seller'),301,$id]] as [$actor,$ticket,$attachment]) {
            try { $this->download($actor,$ticket,$attachment); self::fail('Cross-ticket download accepted'); }
            catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) { self::assertContains($e->getModel(),[Ticket::class,SupportAttachment::class]); }
        }
        $this->deny(fn ()=>$this->download(null,101,$id),403);
        $this->deny(fn ()=>$this->download($this->actor(90,'staff'),101,$id),403);
        self::assertSame(200,$this->download($this->actor(90,'staff',['view_all_support_tickets']),101,$id)->getStatusCode());
    }
    public function testStoragePathTamperingAndChangedFileBytesAreRejected(): void
    {
        $this->replyWithFile(); $item=SupportAttachment::firstOrFail(); $original=$item->storage_key;
        foreach (['../secret','attachments/../../.env','https://example.invalid/private','C:\\Windows\\win.ini'] as $path) {
            $this->table('support_attachments')->where('id',$item->id)->update(['storage_key'=>$path]);
            $this->deny(fn ()=>$this->download($this->actor(11),101,$item->id),404);
        }
        $this->table('support_attachments')->where('id',$item->id)->update(['storage_key'=>$original]);
        file_put_contents($this->root.'/'.$original,'changed bytes');
        $this->deny(fn ()=>$this->download($this->actor(11),101,$item->id),404);
    }
    public function testTicketUpdateFailureRollsBackPrivateMetadataAndRemovesOnlyNewBytes(): void
    {
        $this->replyWithFile(); $existing=SupportAttachment::firstOrFail();
        $this->table('tickets')->where('id',101)->update(['status'=>'open']);
        $this->db->getConnection()->statement("CREATE TRIGGER fail_support BEFORE UPDATE ON tickets BEGIN SELECT RAISE(ABORT,'private fixture failure'); END");
        try { $this->replyWithFile(); self::fail('Injected failure ignored'); }
        catch (\Illuminate\Database\QueryException $e) { self::assertStringContainsString('private fixture failure',$e->getMessage()); }
        self::assertSame(1,$this->table('support_attachments')->count()); self::assertSame(1,$this->table('ticket_replies')->count());
        self::assertCount(1,glob($this->root.'/attachments/*')); self::assertSame('private bytes',file_get_contents($this->root.'/'.$existing->storage_key));
    }
    public function testInvalidMimeAndExcessFilesNeverCreatePrivateBytes(): void
    {
        $files=[UploadedFile::fake()->createWithContent('picture.svg','<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')];
        try { $this->replyWithFile($files); self::fail('Active SVG accepted'); }
        catch (\Illuminate\Validation\ValidationException $e) { self::assertArrayHasKey('support_files.0',$e->errors()); }
        $files=array_fill(0,6,UploadedFile::fake()->createWithContent('evidence.txt','Evidence'));
        try { $this->replyWithFile($files); self::fail('Excess files accepted'); }
        catch (\Illuminate\Validation\ValidationException $e) { self::assertArrayHasKey('support_files',$e->errors()); }
        self::assertSame(0,$this->table('support_attachments')->count()); self::assertDirectoryDoesNotExist($this->root);
    }
    public function testNewTicketAttachmentIsBoundToCreatedOwnerNotPayloadIds(): void
    {
        $ticket=(new SupportTicketAccess())->create($this->actor(11),'customer',['subject'=>'Issue','details'=>'Help','user_id'=>22,'ticket_id'=>201,'support_files'=>[UploadedFile::fake()->createWithContent('evidence.txt','Initial private evidence')]]);
        $item=SupportAttachment::firstOrFail(); self::assertSame($ticket->id,(int)$item->ticket_id); self::assertSame(11,(int)$item->user_id); self::assertNull($item->ticket_reply_id);
        self::assertCount(1,(new SupportAttachments())->forMessage($ticket));
    }

    public function testFirstStaffReplyAssignsAnOwnerAndLaterRepliesDoNotSilentlyReassign(): void
    {
        $grants=['view_all_support_tickets','reply_to_support_tickets']; $access=new SupportTicketAccess();
        $access->reply($this->actor(90,'staff',$grants),'staff',['ticket_id'=>101,'reply'=>'Staff response','status'=>'open'],true);
        $access->reply($this->actor(91,'staff',$grants),'staff',['ticket_id'=>101,'reply'=>'Second response','status'=>'open'],true);
        self::assertSame(90,(int)$this->table('support_case_progress')->first()->owner_id);
        self::assertSame(1,$this->table('support_case_events')->count());
        self::assertSame('first_response',$this->table('support_case_events')->first()->action);
    }

    public function testAssignmentEscalationAndClearedDeadlineAreAuditedWithoutChangingTicketOrMoney(): void
    {
        $workflow=new \App\Services\SupportCaseWorkflow(); $actor=$this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']);
        $due=now()->utc()->addDay()->format('Y-m-d\TH:i');
        $progress=$workflow->update($actor,101,['owner_id'=>90,'next_update_at'=>$due,'action'=>'assign','reason'=>'Initial triage']);
        self::assertSame(90,(int)$progress->owner_id);
        $progress=$workflow->update($actor,101,['owner_id'=>91,'next_update_at'=>$due,'action'=>'escalate','reason'=>'Specialist follow-up']);
        self::assertSame(91,(int)$progress->owner_id); self::assertNotNull($progress->escalated_at);
        self::assertSame('open',$this->table('tickets')->find(101)->status);
        $workflow->update($actor,101,['owner_id'=>91,'action'=>'assign','reason'=>'Explicitly clearing the old update commitment']);
        self::assertNull($this->table('support_case_progress')->first()->next_update_at);
        $last=$this->table('support_case_events')->orderByDesc('id')->first();
        self::assertNotNull(json_decode($last->before_state,true)['next_update_at']);
        self::assertNull(json_decode($last->after_state,true)['next_update_at']);
        self::assertSame(3,$this->table('support_case_events')->count());
    }

    public function testWorkflowRejectsUnauthorizedActorsInvalidOwnersAndPastDeadlines(): void
    {
        $workflow=new \App\Services\SupportCaseWorkflow(); $input=['owner_id'=>90,'action'=>'assign','reason'=>'Triage'];
        foreach ([null,$this->actor(11),$this->actor(33,'seller'),$this->actor(90,'staff'),$this->actor(90,'admin')] as $actor) { $this->deny(fn ()=>$workflow->update($actor,101,$input),403); }
        $actor=$this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']);
        foreach ([11,33,92] as $id) { $this->deny(fn ()=>$workflow->update($actor,101,array_merge($input,['owner_id'=>$id])),403); }
        $this->deny(fn ()=>$workflow->update($actor,101,array_merge($input,['next_update_at'=>now()->utc()->subDay()->format('Y-m-d\TH:i')])),422);
        try { $workflow->update($actor,101,array_merge($input,['action'=>'escalate'])); self::fail('Escalation without next update accepted'); }
        catch (\Illuminate\Validation\ValidationException $e) { self::assertArrayHasKey('next_update_at',$e->errors()); }
        self::assertSame(0,$this->table('support_case_progress')->count()); self::assertSame(0,$this->table('support_case_events')->count());
    }

    public function testWorkflowEventFailureRollsBackAssignmentAndStaffReply(): void
    {
        $this->db->getConnection()->statement("CREATE TRIGGER fail_case_event BEFORE INSERT ON support_case_events BEGIN SELECT RAISE(ABORT,'case event failure'); END");
        $actor=$this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']);
        try { (new SupportTicketAccess())->reply($actor,'staff',['ticket_id'=>101,'reply'=>'First staff reply','status'=>'solved'],true); self::fail('Event failure ignored'); }
        catch (\Illuminate\Database\QueryException $e) { self::assertStringContainsString('case event failure',$e->getMessage()); }
        self::assertSame(0,$this->table('ticket_replies')->count()); self::assertSame(0,$this->table('support_case_progress')->count()); self::assertSame('open',$this->table('tickets')->find(101)->status);
    }

    public function testUtcNextUpdateRemainsCorrectUnderNonUtcApplicationTimezone(): void
    {
        $previous=date_default_timezone_get();
        try {
            date_default_timezone_set('Asia/Karachi');
            $due=now()->utc()->addHour()->startOfMinute();
            $workflow=new \App\Services\SupportCaseWorkflow();
            $workflow->update($this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']),101,['owner_id'=>90,'next_update_at'=>$due->format('Y-m-d\TH:i'),'action'=>'assign','reason'=>'UTC commitment']);
            $summary=$workflow->summary(Ticket::findOrFail(101));
            self::assertSame($due->getTimestamp(),$summary['progress']->next_update_at->getTimestamp()); self::assertFalse((bool)$summary['overdue']);
            $this->table('support_case_progress')->update(['next_update_at'=>now()->utc()->subHour()->format('Y-m-d H:i:s')]);
            self::assertTrue((bool)$workflow->summary(Ticket::findOrFail(101))['overdue']);
        } finally { date_default_timezone_set($previous); }
    }

    public function testNeedsAttentionQueueFindsUnassignedOverdueAndEscalatedActiveCases(): void
    {
        $this->table('support_case_progress')->insert([
            ['ticket_id'=>101,'owner_id'=>90,'next_update_at'=>now()->utc()->subHour(),'escalated_at'=>null],
            ['ticket_id'=>201,'owner_id'=>91,'next_update_at'=>now()->utc()->addHour(),'escalated_at'=>null],
        ]);
        $views=new class { public array $calls=[]; public function make($view,$data=[],$mergeData=[]) { $this->calls[]=$data; return new \Symfony\Component\HttpFoundation\Response('queue'); } };
        $this->app->instance('view',$views);
        $request=Request::create('/admin/support_ticket','GET',['needs_attention'=>1]); $request->setUserResolver(fn ()=>$this->actor(90,'staff',['view_all_support_tickets'])); $this->app->instance('request',$request); \Illuminate\Pagination\PaginationState::resolveUsing($this->app);
        (new \App\Http\Controllers\SupportTicketController())->admin_index($request);
        $ids=$views->calls[0]['tickets']->pluck('id')->sort()->values()->all(); self::assertSame([101,301],$ids);
        $this->table('support_case_progress')->where('ticket_id',201)->update(['owner_id'=>92]);
        (new \App\Http\Controllers\SupportTicketController())->admin_index($request);
        self::assertSame([101,201,301],$views->calls[1]['tickets']->pluck('id')->sort()->values()->all());
        self::assertTrue((bool)(new \App\Services\SupportCaseWorkflow())->summary(Ticket::findOrFail(201))['owner_unavailable']);
        $this->table('support_case_progress')->where('ticket_id',201)->update(['owner_id'=>91]);
        $this->table('support_case_progress')->where('ticket_id',201)->update(['escalated_at'=>now()->utc()]);
        (new \App\Http\Controllers\SupportTicketController())->admin_index($request);
        self::assertSame([101,201,301],$views->calls[2]['tickets']->pluck('id')->sort()->values()->all());
    }

    public function testRealTicketAndEmailViewsSanitizeHistoricalContentAndUseProtectedFiles(): void
    {
        $this->replyWithFile(); $item=SupportAttachment::firstOrFail();
        $this->table('tickets')->where('id',101)->update(['details'=>'<b>Historical details</b><img src="https://evil.invalid/tracker" onerror="attack()">','files'=>'999']);
        $this->table('ticket_replies')->update(['reply'=>'<em>Historical reply</em><script>attack()</script>','files'=>'999']);
        $actor=$this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']);
        (new \App\Services\SupportCaseWorkflow())->update($actor,101,['owner_id'=>90,'action'=>'assign','reason'=>'INTERNAL_ONLY_NOTE']);
        $views=$this->blade($actor);
        $ticket=Ticket::findOrFail(101); $ticket->load('ticketreplies'); $ticket_replies=$ticket->ticketreplies;
        foreach (['frontend.user.support_ticket.show','seller.support_ticket.show','backend.support.support_tickets.show'] as $view) {
            $html=$views->make($view,compact('ticket','ticket_replies'))->render();
            self::assertStringContainsString('<b>Historical details</b>',$html); self::assertStringContainsString('<em>Historical reply</em>',$html);
            self::assertStringNotContainsString('evil.invalid',$html); self::assertStringNotContainsString('attack()',$html);
            self::assertStringContainsString('/support-files/101/'.$item->id,$html); self::assertStringNotContainsString($item->storage_key,$html);
            self::assertStringContainsString('name="support_files[]"',$html); self::assertStringNotContainsString('name="attachments"',$html);
            self::assertStringContainsString('Older attachments are awaiting privacy review',$html);
            if ($view !== 'backend.support.support_tickets.show') { self::assertStringNotContainsString('INTERNAL_ONLY_NOTE',$html); }
        }
        $html=$views->make('emails.support',['content'=>'Response','sender'=>'Support','link'=>'http://localhost/ticket','details'=>'<p>Safe mail</p><script>attack()</script>'])->render();
        self::assertStringContainsString('<p>Safe mail</p>',$html); self::assertStringNotContainsString('attack()',$html);
        $summary=(new \App\Services\SupportCaseWorkflow())->summary($ticket); self::assertCount(0,$summary['events']);
        self::assertArrayNotHasKey('escalation_reason',$summary['progress']->getAttributes());
    }

    public function testPrivateDownloadRouteUsesTicketAuthorizationAndSafeHeaders(): void
    {
        $this->replyWithFile(); $id=SupportAttachment::firstOrFail()->id;
        $this->blade($this->actor(11));
        $router=$this->app->make('router'); $router->get('support-files/{ticket}/{attachment}',[\App\Http\Controllers\SupportAttachmentController::class,'download']);
        $request=Request::create('/support-files/101/'.$id,'GET'); $request->setUserResolver(fn ()=>$this->actor(11)); $this->app->instance('request',$request);
        $response=$router->dispatch($request); self::assertSame(200,$response->getStatusCode()); self::assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $request=Request::create('/support-files/101/'.$id,'GET'); $request->setUserResolver(fn ()=>$this->actor(22)); $this->app->instance('request',$request);
        try { $router->dispatch($request); self::fail('Routed foreign download accepted'); }
        catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) { self::assertSame(Ticket::class,$e->getModel()); }
    }

    public function testPublicRootConfigurationIsRejectedBeforeAnyAttachmentBytesAreWritten(): void
    {
        $public=$this->root.'/served'; mkdir($public,0755,true); $this->app->usePublicPath($public);
        $this->app->make('config')->set('filesystems.disks.support_private.root',$public.'/support');
        $this->deny(fn ()=>$this->replyWithFile(),409);
        self::assertSame(0,$this->table('support_attachments')->count()); self::assertSame(0,$this->table('ticket_replies')->count());
        self::assertSame([],glob($public.'/support/attachments/*'));
    }

    public function testOversizeFileAndBodySuppliedFilePathAreRejected(): void
    {
        foreach ([[UploadedFile::fake()->create('large.txt',10241,'text/plain')],['C:\\Windows\\win.ini']] as $files) {
            try { $this->replyWithFile($files); self::fail('Unsafe file accepted'); }
            catch (\Illuminate\Validation\ValidationException $e) { self::assertArrayHasKey('support_files.0',$e->errors()); }
        }
        self::assertSame(0,$this->table('support_attachments')->count()); self::assertDirectoryDoesNotExist($this->root);
    }

    public function testDemoModeCannotMutateCaseOwnershipOrAudit(): void
    {
        $oldEnv=$_ENV['DEMO_MODE']??null; $oldServer=$_SERVER['DEMO_MODE']??null; $oldProcess=getenv('DEMO_MODE');
        try {
            $_ENV['DEMO_MODE']=$_SERVER['DEMO_MODE']='On'; putenv('DEMO_MODE=On');
            $this->deny(fn ()=>(new \App\Services\SupportCaseWorkflow())->update($this->actor(90,'staff',['view_all_support_tickets','reply_to_support_tickets']),101,['owner_id'=>90,'action'=>'assign','reason'=>'Attempted demo edit']),403);
            self::assertSame(0,$this->table('support_case_progress')->count()); self::assertSame(0,$this->table('support_case_events')->count());
        } finally {
            if ($oldEnv===null) { unset($_ENV['DEMO_MODE']); } else { $_ENV['DEMO_MODE']=$oldEnv; }
            if ($oldServer===null) { unset($_SERVER['DEMO_MODE']); } else { $_SERVER['DEMO_MODE']=$oldServer; }
            putenv($oldProcess===false?'DEMO_MODE':'DEMO_MODE='.$oldProcess);
        }
    }

    private function blade(User $actor)
    {
        $fs=new \Illuminate\Filesystem\Filesystem(); $cache=$this->root.'/blade';
        foreach (['frontend/layouts/user_panel','seller/layouts/app','backend/layouts/app'] as $layout) {
            $path=$cache.'/views/'.$layout.'.blade.php'; $fs->makeDirectory(dirname($path),0755,true,true); $fs->put($path,"@yield('panel_content')@yield('content')");
        }
        $this->app->make('config')->set('app.locale','en');
        \Illuminate\Support\Facades\Cache::swap(new \Illuminate\Cache\Repository(new \Illuminate\Cache\ArrayStore()));
        $this->db->getConnection()->getSchemaBuilder()->create('translations',function(Blueprint $t) { $t->increments('id'); $t->string('lang'); $t->string('lang_key'); $t->text('lang_value'); $t->timestamps(); });
        $request=Request::create('http://localhost'); $request->setUserResolver(fn ()=>$actor);
        $session=new \Illuminate\Session\Store('support-views',new \Illuminate\Session\ArraySessionHandler(120)); $request->setLaravelSession($session); $this->app->instance('session',$session); $this->app->instance('request',$request);
        $routes=new \Illuminate\Routing\RouteCollection();
        foreach (['support_ticket.seller_store'=>'support_ticket/reply','seller.support_ticket.reply_store'=>'seller/support_ticket/reply','support_ticket.admin_store'=>'admin/support_ticket/reply','support_attachments.download'=>'support-files/{ticket}/{attachment}','support_ticket.progress'=>'admin/support_ticket/{ticket}/progress'] as $name=>$uri) { $routes->add(new \Illuminate\Routing\Route('GET',$uri,['as'=>$name,'uses'=>fn ()=>'unused'])); }
        $this->app->instance('url',new \Illuminate\Routing\UrlGenerator($routes,$request));
        $resolver=new \Illuminate\View\Engines\EngineResolver(); $resolver->register('blade',fn ()=>new \Illuminate\View\Engines\CompilerEngine(new \Illuminate\View\Compilers\BladeCompiler($fs,$cache)));
        $views=new \Illuminate\View\Factory($resolver,new \Illuminate\View\FileViewFinder($fs,[$cache.'/views',resource_path('views')]),new \Illuminate\Events\Dispatcher($this->app));
        $views->setContainer($this->app); $views->share('errors',new \Illuminate\Support\ViewErrorBag()); $this->app->instance('view',$views);
        return $views;
    }
    private function replyWithFile(?array $files=null)
    {
        return (new SupportTicketAccess())->reply($this->actor(11),'customer',['ticket_id'=>101,'reply'=>'Private reply','support_files'=>$files??[UploadedFile::fake()->createWithContent('evidence.txt','private bytes')]]);
    }
    private function actor(int $id,string $role='customer',array $grants=[]): User
    {
        $actor=(new class extends User { public array $grants=[]; public function can($abilities,$arguments=[]): bool { return in_array($abilities,$this->grants,true); } })->setRawAttributes(['id'=>$id,'user_type'=>$role,'banned'=>false]); $actor->grants=$grants; return $actor;
    }
    private function download(?User $actor,int $ticket,$attachment)
    {
        $request=Request::create('/support-files/'.$ticket.'/'.$attachment); $request->setUserResolver(fn ()=>$actor);
        return (new \App\Http\Controllers\SupportAttachmentController())->download($request,$ticket,$attachment,new SupportTicketAccess(),new SupportAttachments());
    }
    private function table(string $name) { return $this->db->getConnection()->table($name); }
    private function deny(callable $call,int $status): void { try { $call(); self::fail('Unsafe request accepted'); } catch (HttpException $e) { self::assertSame($status,$e->getStatusCode()); } }
}
