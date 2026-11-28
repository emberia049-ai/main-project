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
        $this->assertFileExists($root.'/resources/js/Layouts/AdminLayout.vue');

        $package = json_decode((string) file_get_contents($root.'/package.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('test:e2e', $package['scripts'] ?? []);
        $this->assertArrayHasKey('@playwright/test', $package['devDependencies'] ?? []);
    }
}