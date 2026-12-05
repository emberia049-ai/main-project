<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun5BacklogTest extends TestCase
{
    public function test_run_5_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_5.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_5.md'));
        $this->assertStringContainsString('e2e-verify.ps1', $contents);
    }
}