<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun11BacklogTest extends TestCase
{
    public function test_run_11_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_11.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_11.md'));
        $this->assertStringContainsString('facebook_chat.legacy', $contents);
        $this->assertStringContainsString('facebook-comment.legacy', $contents);
        $this->assertStringContainsString('General settings logos', $contents);
    }
}