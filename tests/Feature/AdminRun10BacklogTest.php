<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun10BacklogTest extends TestCase
{
    public function test_run_10_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_10.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_10.md'));
        $this->assertStringContainsString('google-firebase.legacy', $contents);
        $this->assertStringContainsString('KYC live S3 staging', $contents);
        $this->assertStringContainsString('COMMERCE_E2E_WORKERS', $contents);
    }
}