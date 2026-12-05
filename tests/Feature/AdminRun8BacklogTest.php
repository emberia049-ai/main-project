<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun8BacklogTest extends TestCase
{
    public function test_run_8_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_8.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_8.md'));
        $this->assertStringContainsString('smtp_settings.legacy', $contents);
        $this->assertStringContainsString('file_system.legacy', $contents);
        $this->assertStringContainsString('social_login.legacy', $contents);
    }
}
