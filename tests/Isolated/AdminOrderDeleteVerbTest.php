<?php

namespace Tests\Isolated;

use PHPUnit\Framework\TestCase;

class AdminOrderDeleteVerbTest extends TestCase
{
    public function test_order_history_deletion_is_fail_closed_and_controls_are_removed(): void
    {
        $root = dirname(__DIR__, 2);
        $routes = file_get_contents($root.'/routes/admin.php');
        $view = file_get_contents($root.'/resources/views/backend/sales/index.blade.php');
        $controller = file_get_contents($root.'/app/Http/Controllers/OrderController.php');

        self::assertStringContainsString("Route::post('/orders/{id}/delete', 'destroy')->name('admin.order.destroy')", $routes);
        self::assertStringNotContainsString("Route::get('/orders/{id}', 'destroy')", $routes);
        self::assertStringNotContainsString('admin.order.destroy', $view);
        self::assertStringNotContainsString('bulk-order-delete', $view);
        self::assertStringContainsString("abort(409, translate('Order history is retained.", $controller);
        self::assertStringContainsString("abort(409, translate('Order history is retained. Cancel each order", $controller);
        self::assertStringContainsString("Route::post('/orders/update_payment_status', 'update_payment_status')", $routes);
        self::assertStringContainsString("'permission:update_order_payment_status'", $controller);
    }
}
