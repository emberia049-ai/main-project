<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AddonsIndexController;
use Tests\TestCase;

class AdminRun12BacklogTest extends TestCase
{
    public function test_run_12_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_12.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_12.md'));
        $this->assertStringContainsString('general_setting.logos.store', $contents);
        $this->assertStringContainsString('currency.legacy', $contents);
        $this->assertStringContainsString('KYC live S3', $contents);
    }

    public function test_addons_index_includes_marketplace_testid_in_vue(): void
    {
        $vue = (string) file_get_contents(base_path('resources/js/Pages/Admin/Addons/Index.vue'));
        $this->assertStringContainsString('admin-addons-marketplace', $vue);
        $controller = (string) file_get_contents(base_path('app/Http/Controllers/Admin/AddonsIndexController.php'));
        $this->assertStringContainsString("route('addons.marketplace')", $controller);
        $this->assertStringContainsString('Bighouz Addon Marketplace', $controller);
    }

    public function test_addon_marketplace_response_matches_legacy_view_contract(): void
    {
        $payload = (new AddonsIndexController())->marketplace()->getData(true);

        $this->assertCount(1, $payload);
        $this->assertSame('Bighouz Addon Marketplace', $payload[0]['name']);
        $this->assertNull($payload[0]['link']);
        $this->assertArrayHasKey('short_description', $payload[0]);
    }
}
