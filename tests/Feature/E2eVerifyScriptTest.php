<?php

namespace Tests\Feature;

use Tests\TestCase;

class E2eVerifyScriptTest extends TestCase
{
    public function test_e2e_verify_script_primes_route_cache_and_port_8000(): void
    {
        $path = base_path('scripts/e2e-verify.ps1');
        $this->assertFileExists($path);
        $script = (string) file_get_contents($path);
        $this->assertStringContainsString('route:cache', $script);
        $this->assertStringContainsString('route:clear', $script);
        $this->assertStringContainsString('8000', $script);
        $this->assertStringContainsString('COMMERCE_E2E_FIXTURES', $script);
    }
}