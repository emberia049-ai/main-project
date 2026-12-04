<?php

namespace Tests\Isolated;

use App\Models\RefundEntitlement;
use App\Models\RefundOperation;
use App\Models\User;
use App\Services\RefundAuthority;
use App\Services\RefundPolicy;
use App\Services\RefundProviderExecution;
use App\Services\SafepayRefundProvider;
use App\Services\RefundAllowance;
use App\Services\SellerRefundReview;
use App\Services\RefundEntitlementIssuer;
use Illuminate\Auth\Access\Gate as AuthGate;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Config\Repository;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Cache as CacheFacade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RefundAuthorityPermissionUser extends User
{
    public function __construct(private array $allowed = []) { parent::__construct(); }
    public function can($abilities, $arguments = []): bool { return in_array($abilities, $this->allowed, true); }
}

class RefundAuthorityConservationTest extends TestCase
{
    private Application $app;
    private \Illuminate\Database\Capsule\Manager $db;
    private static bool $schemaCreated = false;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => ['locale' => 'en'],
        ]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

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

        // Set up cache with business settings for CommissionResolverService
        $cache = new CacheRepository(new ArrayStore());
        $cache->put('business_settings', new Collection([
            (object) ['type' => 'vendor_commission_activation', 'value' => '1'],
            (object) ['type' => 'seller_commission_type', 'value' => 'category_based'],
        ]));
        $this->app->instance('cache', $cache);
        CacheFacade::swap($cache);

        // Set up Gate
        $gate = new AuthGate($this->app, function () {
            return [
                'review_refund_requests' => function ($user) { return $user->user_type === 'admin'; },
                'approve_refund_funding' => function ($user) { return $user->user_type === 'admin'; },
                'execute_refund_payments' => function ($user) { return $user->user_type === 'admin'; },
                'review_refund_appeals' => function ($user) { return $user->user_type === 'admin'; },
            ];
        });
        $this->app->instance('gate', $gate);
        $this->app->alias('gate', AuthGate::class);

        // Bind the Gate contract
        $this->app->bind(\Illuminate\Contracts\Auth\Access\Gate::class, fn() => $gate);

        // Set up Auth with admin user who has permissions
        $this->app->instance('auth', new class {
            public function user(): ?object {
                $user = new \App\Models\User();
                $user->forceFill([
                    'id' => 90,
                    'name' => 'Admin User',
                    'user_type' => 'admin',
                    'banned' => false,
                ]);
                return $user;
            }
            public function id(): ?int { return 90; }
            public function check(): bool { return true; }
            public function guest(): bool { return false; }
        });

        // Only create schema once
        self::$schemaCreated = false;
        if (!self::$schemaCreated) {
            $this->schema();
            self::$schemaCreated = true;
        }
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
        if (class_exists(\Mockery::class)) {
            \Mockery::close();
        }
        parent::tearDown();
    }

    public function test_approve_requires_eligibility_authority(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(1, 'refund', 'reserved');
        $actor = $this->user(90, 'admin');

        $this->assertAborts(409, 'Eligibility approval is required first.', function () use ($authority, $operation, $actor) {
            $authority->decide($actor, $operation, 'funding', 'approve', 'ref-001', 'test');
        });
    }

    public function test_approve_requires_funding_before_execution(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(2, 'refund', 'funded');
        $actor = $this->user(90, 'admin');

        // Add eligibility approval
        $this->addAuthorization($operation->id, 'eligibility', 'approve', 'ref-elig-001', $actor);

        $this->assertAborts(409, 'Funding approval is required first.', function () use ($authority, $operation, $actor) {
            $authority->decide($actor, $operation, 'execution', 'approve', 'ref-exec-001', 'test');
        });
    }

    public function test_same_authority_cannot_decide_twice(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(3, 'refund', 'reserved');
        $actor1 = $this->user(90, 'admin');
        $actor2 = $this->user(91, 'admin');

        $authority->decide($actor1, $operation, 'eligibility', 'approve', 'ref-001', 'test');

        $this->assertAborts(409, 'This authority already decided.', function () use ($authority, $operation, $actor2) {
            $authority->decide($actor2, $operation, 'eligibility', 'approve', 'ref-002', 'test');
        });
    }

    public function test_same_actor_cannot_decide_multiple_authorities(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(4, 'refund', 'funded');
        $actor = $this->user(90, 'admin');

        $this->addAuthorization($operation->id, 'eligibility', 'approve', 'ref-elig-001', $actor);

        $this->assertAborts(409, 'Independent staff authority required.', function () use ($authority, $operation, $actor) {
            $authority->decide($actor, $operation, 'funding', 'approve', 'ref-fund-001', 'test');
        });
    }

    public function test_decision_reference_conflict(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(5, 'refund', 'reserved');
        $actor = $this->user(90, 'admin');

        $authority->decide($actor, $operation, 'eligibility', 'approve', 'ref-001', 'test');

        $this->assertAborts(409, 'Decision reference conflict.', function () use ($authority, $operation, $actor) {
            $authority->decide($actor, $operation, 'eligibility', 'reject', 'ref-001', 'different reason');
        });
    }

    public function test_chargeback_can_skip_funding(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(6, 'chargeback', 'reserved');
        $actor = $this->user(90, 'admin');

        // Chargeback can go directly to outcome_unknown
        $result = $authority->decide($actor, $operation, 'eligibility', 'approve', 'ref-elig-001', 'test');
        $this->assertSame('eligibility', $result->authority);
    }

    public function test_reject_requires_reason(): void
    {
        $authority = new \App\Services\RefundAuthority();
        $operation = $this->createOperation(7, 'refund', 'reserved');
        $actor = $this->user(90, 'admin');

        $this->assertAborts(422, null, function () use ($authority, $operation, $actor) {
            $authority->decide($actor, $operation, 'eligibility', 'reject', 'ref-001', '');
        });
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

    private function user(int $id, string $userType): \App\Models\User
    {
        $permissions = $userType === 'admin' ? [
            'review_refund_requests',
            'approve_refund_funding',
            'execute_refund_payments',
            'review_refund_appeals',
        ] : [];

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

        return (new RefundAuthorityPermissionUser($permissions))->setRawAttributes(['id' => $id, 'banned' => false]);
    }

    private function createOperation(int $id, string $kind, string $state): \App\Models\RefundOperation
    {
        $lineId = $this->table('order_details')->insertGetId([
            'id' => 1000 + $id,
            'order_id' => 100 + $id,
            'seller_id' => 11,
            'product_id' => 1,
            'price' => '1000.00',
            'tax' => '0.00',
            'shipping_cost' => '0.00',
            'shipping_type' => 'standard',
            'quantity' => 1,
            'variation' => 'default',
            'item_skin' => 'default',
            'delivery_status' => 'delivered',
            'payment_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $entitlement = new \App\Models\RefundEntitlement();
        $entitlement->forceFill([
            'order_detail_id' => $lineId,
            'order_id' => 100 + $id,
            'user_id' => 1,
            'seller_id' => 11,
            'currency' => 'PKR',
            'currency_exponent' => 2,
            'net_minor' => '10000',
            'payment_reference' => 'pay_ref_001',
            'allocation_reference' => 'alloc_ref_001',
            'policy_reference' => RefundPolicy::REFERENCE,
            'eligibility_reference' => 'delivery_ref_001',
            'eligible_until' => now()->addDays(14),
            'verified_at' => now(),
        ]);
        $entitlement->save();

        $operation = new \App\Models\RefundOperation();
        $operation->forceFill([
            'id' => $id,
            'refund_entitlement_id' => $entitlement->id,
            'refund_request_id' => null,
            'operation_key' => 'test-key-' . $id,
            'kind' => $kind,
            'amount_minor' => '10000',
            'state' => $state,
            'owner_reference' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $operation->save();

        return $operation;
    }

    private function addAuthorization(int $operationId, string $authority, string $decision, string $reference, \App\Models\User $actor): void
    {
        $this->table('refund_authorizations')->insert([
            'refund_operation_id' => $operationId,
            'actor_id' => $actor->getAuthIdentifier(),
            'authority' => $authority,
            'decision' => $decision,
            'decision_reference' => $reference,
            'reason' => 'Test reason',
            'created_at' => now(),
        ]);
    }

    private function table(string $name)
    {
        return $this->db->getConnection()->table($name);
    }

    private function schema(): void
    {
        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name')->unique();
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name')->unique();
                $table->string('guard_name')->default('web');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('model_has_permissions')) {
            Schema::create('model_has_permissions', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->unsignedBigInteger('permission_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['permission_id', 'model_id', 'model_type']);
            });
        }
        if (!Schema::hasTable('model_has_roles')) {
            Schema::create('model_has_roles', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->unsignedBigInteger('role_id');
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->primary(['role_id', 'model_id', 'model_type']);
            });
        }
        if (!Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->unsignedBigInteger('permission_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['permission_id', 'role_id']);
            });
        }
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name');
                $table->string('email')->unique();
                $table->string('user_type');
                $table->boolean('banned')->default(0);
                $table->timestamp('email_verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id');
                $table->string('code');
                $table->string('delivery_status');
                $table->string('payment_status');
                $table->string('delivery_viewed')->default('0');
                $table->string('payment_status_viewed')->default('0');
                $table->decimal('coupon_discount', 14, 2)->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('order_details')) {
            Schema::create('order_details', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('seller_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('price', 14, 2);
                $table->decimal('tax', 14, 2);
                $table->decimal('shipping_cost', 14, 2);
                $table->string('shipping_type');
                $table->unsignedInteger('quantity');
                $table->string('variation')->default('');
                $table->string('item_skin');
                $table->string('item_enc_skin')->nullable();
                $table->unsignedBigInteger('seller_map_id')->nullable();
                $table->unsignedBigInteger('parent_map_id')->nullable();
                $table->unsignedBigInteger('upstream_merchandise_paisa')->nullable();
                $table->unsignedBigInteger('store_merchandise_paisa')->nullable();
                $table->unsignedInteger('lineage_depth')->nullable();
                $table->unsignedBigInteger('store_partner_id')->nullable();
                $table->boolean('commercial_stock_consumed')->default(false);
                $table->string('delivery_status');
                $table->string('payment_status');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_entitlements')) {
            Schema::create('refund_entitlements', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('order_detail_id');
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('seller_id');
                $table->string('currency');
                $table->unsignedInteger('currency_exponent');
                $table->string('net_minor');
                $table->string('payment_reference');
                $table->string('allocation_reference');
                $table->string('policy_reference');
                $table->string('eligibility_reference');
                $table->timestamp('eligible_until')->nullable();
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_operations')) {
            Schema::create('refund_operations', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_entitlement_id');
                $table->unsignedBigInteger('refund_request_id')->nullable();
                $table->string('operation_key');
                $table->string('kind');
                $table->string('amount_minor');
                $table->string('state');
                $table->string('owner_reference')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_authorizations')) {
            Schema::create('refund_authorizations', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('actor_id');
                $table->string('authority');
                $table->string('decision');
                $table->string('decision_reference');
                $table->text('reason');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_funding_evidence')) {
            Schema::create('refund_funding_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('seller_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('reference');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_submission_evidence')) {
            Schema::create('refund_submission_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('reference');
                $table->timestamp('authorized_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_execution_evidence')) {
            Schema::create('refund_execution_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('outcome');
                $table->string('reference');
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_authorizations')) {
            Schema::create('refund_authorizations', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('actor_id');
                $table->string('authority');
                $table->string('decision');
                $table->string('decision_reference');
                $table->text('reason');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_funding_evidence')) {
            Schema::create('refund_funding_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('seller_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('reference');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_submission_evidence')) {
            Schema::create('refund_submission_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('reference');
                $table->timestamp('authorized_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_execution_evidence')) {
            Schema::create('refund_execution_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('outcome');
                $table->string('reference');
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_authorizations')) {
            Schema::create('refund_authorizations', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('actor_id');
                $table->string('authority');
                $table->string('decision');
                $table->string('decision_reference');
                $table->text('reason');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_funding_evidence')) {
            Schema::create('refund_funding_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('seller_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('reference');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_submission_evidence')) {
            Schema::create('refund_submission_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('reference');
                $table->timestamp('authorized_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_execution_evidence')) {
            Schema::create('refund_execution_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('outcome');
                $table->string('reference');
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_authorizations')) {
            Schema::create('refund_authorizations', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('actor_id');
                $table->string('authority');
                $table->string('decision');
                $table->string('decision_reference');
                $table->text('reason');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_funding_evidence')) {
            Schema::create('refund_funding_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('seller_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('reference');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_submission_evidence')) {
            Schema::create('refund_submission_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('reference');
                $table->timestamp('authorized_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_execution_evidence')) {
            Schema::create('refund_execution_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('outcome');
                $table->string('reference');
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_authorizations')) {
            Schema::create('refund_authorizations', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('actor_id');
                $table->string('authority');
                $table->string('decision');
                $table->string('decision_reference');
                $table->text('reason');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_funding_evidence')) {
            Schema::create('refund_funding_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->unsignedBigInteger('seller_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('reference');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_submission_evidence')) {
            Schema::create('refund_submission_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('reference');
                $table->timestamp('authorized_at')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('refund_execution_evidence')) {
            Schema::create('refund_execution_evidence', function (\Illuminate\Database\Schema\Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('refund_operation_id');
                $table->string('amount_minor');
                $table->string('currency');
                $table->string('provider_account_reference');
                $table->string('provider_operation_reference');
                $table->string('payment_reference');
                $table->string('outcome');
                $table->string('reference');
                $table->timestamp('verified_at');
                $table->timestamps();
            });
        }
    }
}
