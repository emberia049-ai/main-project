<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun9BacklogTest extends TestCase
{
    public function test_run_9_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_9.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_9.md'));
        $this->assertStringContainsString('google_analytics.legacy', $contents);
        $this->assertStringContainsString('google_recaptcha.legacy', $contents);
        $this->assertStringContainsString('google-map.legacy', $contents);
    }
}
