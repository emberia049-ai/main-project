<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminRun7BacklogTest extends TestCase
{
    public function test_run_7_backlog_disposition_doc_exists(): void
    {
        $this->assertFileExists(base_path('docs/archive/backlog/BACKLOG_RUN_7.md'));
        $contents = (string) file_get_contents(base_path('docs/archive/backlog/BACKLOG_RUN_7.md'));
        $this->assertStringContainsString('payment_method.legacy', $contents);
        $this->assertStringContainsString('shipping_configuration.legacy', $contents);
        $this->assertStringContainsString('order_configuration.legacy', $contents);
    }
}
