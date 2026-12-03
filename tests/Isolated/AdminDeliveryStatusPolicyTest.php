<?php

namespace Tests\Isolated;

use PHPUnit\Framework\TestCase;

class AdminDeliveryStatusPolicyTest extends TestCase
{
    public function test_delivery_status_route_is_limited_by_actor_scope_permissions_and_enum_transitions(): void
    {
        $root = dirname(__DIR__, 2);
        $controller = file_get_contents($root.'/app/Http/Controllers/OrderController.php');
        $routes = file_get_contents($root.'/routes/admin.php');

        self::assertStringContainsString("in_array(\$actor->user_type, ['admin', 'staff', 'delivery_boy'], true)", $controller);
        self::assertStringContainsString("\$actor->can('update_order_delivery_status')", $controller);
        self::assertStringContainsString("(int) \$order->assign_delivery_boy !== (int) \$actor->id", $controller);
        self::assertStringContainsString("DeliveryStatus::values()", $controller);
        self::assertStringContainsString("\$current->canTransitionTo(\$validated['status'])", $controller);
        self::assertStringContainsString("Route::post('/orders/update_delivery_status', 'update_delivery_status')", $routes);
    }

    public function test_cod_remittance_requires_finance_permission_at_route_and_action(): void
    {
        $root = dirname(__DIR__, 2);
        $controller = file_get_contents($root.'/app/Http/Controllers/DeliveryBoyController.php');
        $routes = file_get_contents($root.'/routes/delivery_boy.php');

        self::assertStringContainsString("->middleware('permission:update_order_payment_status')", $routes);
        self::assertStringContainsString("abort_unless(\$admin->can('update_order_payment_status'), 403)", $controller);
        self::assertStringContainsString("abort(501, 'Courier collection form is not implemented.')", $controller);
    }

    public function test_order_details_is_permission_gated_and_does_not_write_during_read(): void
    {
        $root = dirname(__DIR__, 2);
        $controller = file_get_contents($root.'/app/Http/Controllers/OrderController.php');
        $method = substr($controller, strpos($controller, 'public function order_details'));
        $method = substr($method, 0, strpos($method, 'public function update_delivery_status'));

        self::assertStringContainsString("->only('order_details')", $controller);
        self::assertStringNotContainsString('$order->save()', $method);
    }

    public function test_customer_order_cancellation_writers_are_post_only(): void
    {
        $root = dirname(__DIR__, 2);
        $webRoutes = file_get_contents($root.'/routes/web.php');
        $apiRoutes = file_get_contents($root.'/routes/api.php');

        self::assertStringContainsString("Route::post('/purchase_history/destroy/{id}', 'order_cancel')", $webRoutes);
        self::assertStringNotContainsString("Route::get('/purchase_history/destroy/{id}', 'order_cancel')", $webRoutes);
        self::assertStringContainsString("Route::post('order/cancel/{id}', 'App\\Http\\Controllers\\Api\\V2\\OrderController@order_cancel')", $apiRoutes);
        self::assertStringNotContainsString("Route::get('order/cancel/{id}',", $apiRoutes);
    }
}
