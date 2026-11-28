<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminDashboardOrphanBladeTest extends TestCase
{
    public function test_orphan_admin_dashboard_blade_paths_are_removed(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/backend/dashboard.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/backend/dashboard/dashboard_js.blade.php'));
        $reflection = new \ReflectionMethod(\App\Http\Controllers\AdminController::class, 'top_category_products_section');
        $this->assertNotFalse($reflection);
        $this->assertFalse(method_exists(\App\Http\Controllers\AdminController::class, 'admin_dashboard'));
    }
}