<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun14BacklogTest extends TestCase
{
    public function test_run_14_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_14.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_14.md'));
        $this->assertStringContainsString('languages.legacy', $contents);
        $this->assertStringContainsString('language-configuration', $contents);
        $this->assertStringContainsString('KYC live S3', $contents);
        $this->assertStringContainsString('POS cashier', $contents);
    }
}