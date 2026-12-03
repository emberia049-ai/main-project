<?php

namespace Tests\Isolated;

use App\Http\Middleware\BindApiCartIdentity;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class ApiCartIdentityTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $factory = \Mockery::mock(\Illuminate\Contracts\Routing\ResponseFactory::class);
        $factory->shouldReceive('json')->andReturnUsing(
            fn (array $data, int $status) => new JsonResponse($data, $status)
        );
        $this->app->instance(\Illuminate\Contracts\Routing\ResponseFactory::class, $factory);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_rejects_body_selected_customer_without_sanctum_actor(): void
    {
        $response = $this->runMiddleware(['user_id' => 42], null);
        self::assertSame(401, $response->getStatusCode());
    }

    public function test_rejects_authenticated_customer_selecting_another_identity(): void
    {
        $actor = new User();
        $actor->setAttribute('id', 7);
        $response = $this->runMiddleware(['user_id' => 42], $actor);
        self::assertSame(403, $response->getStatusCode());
    }

    public function test_binds_matching_identity_to_authenticated_actor(): void
    {
        $actor = new User();
        $actor->setAttribute('id', 7);
        $request = Request::create('/api/v2/carts', 'POST', ['user_id' => 7, 'temp_user_id' => str_repeat('b', 20)]);
        $request->setUserResolver(static fn ($guard = null) => $guard === 'sanctum' ? $actor : null);
        $response = (new BindApiCartIdentity())->handle($request, static fn () => new Response('ok'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(7, $request->user_id);
        self::assertNull($request->input('temp_user_id'));
        self::assertSame($actor, $request->user());
    }

    public function test_preserves_guest_bearer_cart_identity_without_customer_id(): void
    {
        $request = Request::create('/api/v2/carts', 'POST', ['temp_user_id' => str_repeat('a', 20)]);
        $response = (new BindApiCartIdentity())->handle($request, static fn () => new Response('ok'));
        self::assertSame(200, $response->getStatusCode());
    }

    private function runMiddleware(array $input, ?User $actor): Response
    {
        $request = Request::create('/api/v2/carts', 'POST', $input);
        $request->setUserResolver(static fn ($guard = null) => $guard === 'sanctum' ? $actor : null);
        return (new BindApiCartIdentity())->handle($request, static fn () => new Response('ok'));
    }
}
