<?php

namespace Tests\Feature;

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
        $this->assertStringContainsString('activeitzone.com/activation/addon', $controller);
    }
}