<?php

namespace Tests\Isolated;

use PHPUnit\Framework\TestCase;

/** Contract checks for M7 Inertia marketplace home (not Blade index_v2). */
class HomeInertiaMarketplaceTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
    }

    public function test_marketplace_home_index_uses_storyboard_components(): void
    {
        $index = file_get_contents($this->root.'/resources/js/Pages/Storefront/Home/Index.vue');
        foreach ([
            'HomeHowItWorks',
            'HomeCompareHint',
            'HomeTrustStrip',
            'HomeHero',
            'HomeFeaturedOffers',
        ] as $component) {
            self::assertStringContainsString($component, $index);
        }
        self::assertStringNotContainsString('showIndustrialDepth', $index);
        self::assertStringNotContainsString('carouselSlides', $index);
    }

    public function test_bighouz_homepage_config_has_m7_sections(): void
    {
        $config = require $this->root.'/config/bighouz_homepage.php';
        self::assertArrayHasKey('how_it_works', $config);
        self::assertArrayHasKey('trust_strip', $config);
        self::assertArrayHasKey('compare_hint', $config);
        self::assertSame(false, $config['features']['show_industrial_depth']);
        self::assertStringNotContainsString('inverter', strtolower($config['hero']['lead']));
    }

    public function test_home_page_resource_maps_m7_dto_keys(): void
    {
        $source = file_get_contents($this->root.'/app/Http/Resources/Storefront/HomePageResource.php');
        foreach (['howItWorks', 'trustStrip', 'compareHint'] as $key) {
            self::assertStringContainsString($key, $source);
        }
    }

    public function test_inertia_routes_expose_compare_index(): void
    {
        $source = file_get_contents($this->root.'/app/Http/Middleware/HandleInertiaRequests.php');
        self::assertStringContainsString("'compare' => route('compare')", $source);
    }

    public function test_homepage_config_exposes_section_copy(): void
    {
        $config = require $this->root.'/config/bighouz_homepage.php';
        self::assertArrayHasKey('sections', $config);
        self::assertArrayHasKey('featured', $config['sections']);
    }

    public function test_home_marketplace_css_covers_m7_sections(): void
    {
        $css = file_get_contents($this->root.'/public/assets/css/bighouz-home-marketplace.css');
        foreach (['.bh-how-it-works', '.bh-compare-hint', '.bh-trust-marketplace', '.bh-catalog-grid'] as $selector) {
            self::assertStringContainsString($selector, $css);
        }
    }
}