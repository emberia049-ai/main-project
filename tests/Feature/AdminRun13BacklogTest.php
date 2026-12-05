<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun13BacklogTest extends TestCase
{
    public function test_run_13_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_13.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_13.md'));
        $this->assertStringContainsString('tax.legacy', $contents);
        $this->assertStringContainsString('general_setting.logos.clear', $contents);
        $this->assertStringContainsString('KYC live S3', $contents);
    }
}