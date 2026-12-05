<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun6BacklogTest extends TestCase
{
    public function test_run_6_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_6.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_6.md'));
        $this->assertStringContainsString('activation.legacy', $contents);
        $this->assertStringContainsString('general_setting.legacy', $contents);
    }
}