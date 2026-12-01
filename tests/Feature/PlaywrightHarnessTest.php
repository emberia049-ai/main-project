<?php

namespace Tests\Feature;

use Tests\TestCase;

class PlaywrightHarnessTest extends TestCase
{
    public function test_playwright_harness_files_are_present(): void
    {
        $root = base_path();

        $this->assertFileExists($root.'/playwright.config.ts');
        $this->assertFileExists($root.'/e2e/commerce-smoke.spec.ts');
        $this->assertFileExists($root.'/e2e/signed-in-commerce.spec.ts');
        $this->assertFileExists($root.'/e2e/admin-inertia.spec.ts');
        $this->assertFileExists($root.'/e2e/helpers/seller-auth.ts');
        $this->assertFileExists($root.'/e2e/helpers/admin-auth.ts');
        $this->assertFileExists($root.'/e2e/helpers/customer-auth.ts');
        $this->assertFileExists($root.'/e2e/helpers/fixture-worker.ts');
        $this->assertFileExists($root.'/e2e/signed-in-customer-checkout.spec.ts');
        $this->assertFileExists($root.'/resources/js/Layouts/AdminLayout.vue');
        $ordersIndex = (string) file_get_contents($root.'/resources/js/Pages/Customer/Orders/Index.vue');
        $this->assertStringContainsString('data-testid="customer-order-payment"', $ordersIndex);

        $package = json_decode((string) file_get_contents($root.'/package.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('test:e2e', $package['scripts'] ?? []);
        $this->assertArrayHasKey('@playwright/test', $package['devDependencies'] ?? []);
        $this->assertFileExists($root.'/docs/testing/E2E_VERIFICATION.md');
        $this->assertFileExists($root.'/scripts/e2e-verify.ps1');
        $e2eScript = (string) file_get_contents($root.'/scripts/e2e-verify.ps1');
        $this->assertStringContainsString('route:cache', $e2eScript);
        $this->assertFileExists($root.'/docs/testing/E2E_FIXTURE_ISOLATION.md');

        $playwrightConfig = (string) file_get_contents($root.'/playwright.config.ts');
        $this->assertStringContainsString("name: 'signed-in'", $playwrightConfig);
        $this->assertStringContainsString('fullyParallel: true', $playwrightConfig);
        $this->assertStringContainsString('e2eWorkers', $playwrightConfig);
        $this->assertStringContainsString("name: 'guest'", $playwrightConfig);
        $this->assertStringContainsString('workers: e2eWorkers', $playwrightConfig);
        $this->assertStringContainsString('commerce:e2e-prepare --workers=', $playwrightConfig);

        $this->assertSame(6, $this->countPlaywrightTests($root.'/e2e/commerce-smoke.spec.ts'));
        $this->assertSame(2, $this->countPlaywrightTests($root.'/e2e/signed-in-commerce.spec.ts'));
        $this->assertSame(17, $this->countPlaywrightTests($root.'/e2e/admin-inertia.spec.ts'));
        $this->assertSame(1, $this->countPlaywrightTests($root.'/e2e/signed-in-customer-checkout.spec.ts'));
        $this->assertSame(26, $this->countPlaywrightTests($root.'/e2e/commerce-smoke.spec.ts')
            + $this->countPlaywrightTests($root.'/e2e/signed-in-commerce.spec.ts')
            + $this->countPlaywrightTests($root.'/e2e/admin-inertia.spec.ts')
            + $this->countPlaywrightTests($root.'/e2e/signed-in-customer-checkout.spec.ts'));
    }

    private function countPlaywrightTests(string $path): int
    {
        $source = (string) file_get_contents($path);

        return preg_match_all('/(?<!\.)test\s*\(/', $source);
    }
}