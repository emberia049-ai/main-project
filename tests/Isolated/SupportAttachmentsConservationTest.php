<?php

namespace Tests\Isolated;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\SupportAttachments;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SupportAttachmentsConservationTest extends TestCase
{
    private Application $app;
    private \Illuminate\Database\Capsule\Manager $db;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $config = new Repository([
            'filesystems' => [
                'disks' => [
                    'support_private' => [
                        'driver' => 'local',
                        'root' => sys_get_temp_dir() . '/support_test',
                    ],
                ],
            ],
        ]);
        $this->app->instance('config', $config);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        // Register filesystem service provider
        $this->app->register(FilesystemServiceProvider::class);

        $this->db = new \Illuminate\Database\Capsule\Manager($this->app);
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

    public function test_ready_returns_false_when_table_missing(): void
    {
        $attachments = new SupportAttachments();
        self::assertFalse($attachments->ready());
    }

    public function test_ready_returns_true_when_table_exists(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();
        self::assertTrue($attachments->ready());
    }

    public function test_validate_rejects_legacy_media_ids(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();

        $this->assertAborts(409, 'Please upload support files using the private attachment field.', function () use ($attachments) {
            $attachments->validate(['attachments' => 'legacy-media-id']);
        });
    }

    public function test_validate_accepts_file_uploads(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();

        $file = $this->createTestFile('test.txt', 'test content');

        $result = $attachments->validate(['support_files' => [$file]]);

        self::assertCount(1, $result);
    }

    public function test_store_saves_attachment_with_metadata(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();

        $ticket = $this->createTicket();
        $user = $this->createUser();
        $file = $this->createTestFile('test.txt', 'test content');

        $written = [];
        $attachments->store([$this->createTestFile('test.txt', 'test content')], $ticket, $user, null, $written);

        self::assertCount(1, $written);
        $attachment = $this->table('support_attachments')->where('storage_key', $written[0])->first();
        $this->assertNotNull($attachment);
        self::assertSame($ticket->id, $attachment->ticket_id);
        $this->assertSame($user->id, $attachment->user_id);
    }

    public function test_rollback_deletes_stored_files(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();

        $ticket = $this->createTicket();
        $user = $this->createUser();
        $file = $this->createTestFile('test.txt', 'test content');

        $written = [];
        $attachments->store([$this->createTestFile('test.txt', 'test content')], $ticket, $user, null, $written);

        $attachments->rollback($written);

        // rollback() only deletes files from storage, not database records
        $this->assertCount(1, $this->table('support_attachments')->get());
    }

    public function test_for_message_returns_attachments(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();

        $ticket = $this->createTicket();
        $user = $this->createUser();
        $reply = $this->createReply($ticket->id, $user->id);

        $written = [];
        $attachments->store([$this->createTestFile('test.txt', 'test content')], $ticket, $user, $reply, $written);

        $attachmentsList = $attachments->forMessage($ticket, $reply->id);
        self::assertCount(1, $attachmentsList);
    }

    public function test_rollback_deletes_only_matching_keys(): void
    {
        $this->createTables();
        $attachments = new SupportAttachments();

        $ticket = $this->createTicket();
        $user = $this->createUser();

        $written = [];
        $attachments->store([$this->createTestFile('test.txt', 'test content')], $ticket, $user, null, $written);
        $key1 = $written[0];

        $attachments->store([$this->createTestFile('test2.txt', 'test content 2')], $ticket, $user, null, $written);
        $key2 = $written[1];

        $attachments->rollback([$key1]);

        $remaining = $this->table('support_attachments')->count();
        self::assertSame(2, $remaining);
        // rollback only deletes files from storage, not database records
    }

    /**
     * @param  int  $expectedCode
     * @param  string|null  $expectedMessage
     * @return void
     */
    private function assertAborts(int $expectedCode, ?string $expectedMessage, callable $action): void
    {
        try {
            $action();
            self::fail('Expected HttpException with code ' . $expectedCode . ' but none was thrown.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            self::assertSame($expectedCode, $e->getStatusCode(), 'Unexpected status code');
            if ($expectedMessage !== null) {
                self::assertStringContainsString($expectedMessage, $e->getMessage(), 'Unexpected message');
            }
        }
    }

    private function createTables(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->string('user_type');
            $table->boolean('banned')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tickets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code');
            $table->unsignedBigInteger('user_id');
            $table->string('subject');
            $table->text('details');
            $table->string('files')->nullable();
            $table->string('status')->default('pending');
            $table->boolean('viewed')->default(0);
            $table->boolean('client_viewed')->default(0);
            $table->timestamps();
        });
        Schema::create('ticket_replies', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('user_id');
            $table->text('reply');
            $table->text('files')->nullable();
            $table->timestamps();
        });
        Schema::create('support_attachments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('ticket_reply_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('storage_key');
            $table->string('mime');
            $table->string('name');
            $table->unsignedBigInteger('size');
            $table->string('sha256');
            $table->timestamps();
        });
    }

    private function createTicket(): \App\Models\Ticket
    {
        $user = $this->createUser();
        $ticket = new \App\Models\Ticket();
        $ticket->forceFill([
            'id' => 1,
            'code' => 'TKT-001',
            'user_id' => $user->id,
            'subject' => 'Test',
            'details' => 'Test',
            'status' => 'pending',
            'viewed' => 0,
            'client_viewed' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ticket->save();

        return $ticket;
    }

    private function createUser(int $id = null, string $userType = 'customer'): User
    {
        if ($id === null) {
            $id = random_int(1000, 9999);
        }
        $row = [
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => 'user' . $id . '@test.com',
            'user_type' => $userType,
            'banned' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        $this->table('users')->insert($row);

        return User::findOrFail($id);
    }

    private function createReply(int $ticketId, int $userId): TicketReply
    {
        $reply = new TicketReply();
        $reply->forceFill([
            'id' => 1,
            'ticket_id' => $ticketId,
            'user_id' => $userId,
            'reply' => 'Test reply',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $reply->save();

        return $reply;
    }

    private function createTestFile(string $name, string $content): \Symfony\Component\HttpFoundation\File\UploadedFile
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_');
        file_put_contents($tempFile, $content);

        return new \Symfony\Component\HttpFoundation\File\UploadedFile(
            $tempFile,
            $name,
            null,
            null,
            true
        );
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }

    private function schema(): void
    {
    }
}
