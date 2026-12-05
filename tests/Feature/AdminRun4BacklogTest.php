<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun4BacklogTest extends TestCase
{
    public function test_run_4_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_4.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_4.md'));
        $this->assertStringContainsString('addons.create', $contents);
        $this->assertStringContainsString('KYC staging execution', $contents);
    }
}