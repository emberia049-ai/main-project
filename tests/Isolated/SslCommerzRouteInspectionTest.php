<?php

namespace Tests\Isolated;

use PHPUnit\Framework\TestCase;

class SslCommerzRouteInspectionTest extends TestCase
{
    public function test_controller_constructor_does_not_query_business_settings(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/app/Http/Controllers/Api/V2/SslCommerzController.php');
        $constructor = preg_match('/public function __construct\(\)\s*\{([^}]*)\}/s', $source, $matches);

        $this->assertSame(1, $constructor);
        $this->assertStringNotContainsString('BusinessSetting::', $matches[1]);
        $this->assertStringContainsString('loadProviderConfiguration();', $source);
    }
}
