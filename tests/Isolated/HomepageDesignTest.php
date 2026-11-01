<?php

namespace Tests\Isolated;

use PHPUnit\Framework\TestCase;

class HomepageDesignTest extends TestCase
{
    private string $root;
    private string $view;
    private string $css;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
        $this->view = file_get_contents($this->root.'/resources/views/frontend/classic/index_v2.blade.php');
        $this->css = file_get_contents($this->root.'/public/assets/css/bighouz-design-system.css');
    }

    public function testCanonicalDesignLayerIsLoadedAfterLegacyInlineTheme(): void
    {
        $layout = file_get_contents($this->root.'/resources/views/frontend/layouts/app.blade.php');
        $tokens = file_get_contents($this->root.'/public/assets/css/bighouz-design-tokens.css');
        self::assertStringContainsString("assets/css/bighouz-design-system.css", $layout);
        self::assertGreaterThan(strpos($layout, '</style>'), strpos($layout, 'bighouz-design-system.css'));
        foreach (['--bh-indigo-600','--bh-bg','--bh-brand','--bh-focus','--bh-radius-lg','--bh-duration'] as $token) {
            self::assertStringContainsString($token, $this->css.$tokens);
        }
    }

    public function testHomepageHasDiscoveryLandmarksAndPreservesLazyCommerceContracts(): void
    {
        foreach (['<main class="bh-page"','role="search"','home-hero-title','featured-categories-title','marketplace-help-title'] as $contract) {
            self::assertStringContainsString($contract, $this->view);
        }
        foreach (['section_featured','todays_deal','section_best_selling','section_home_categories','auction_products'] as $id) {
            self::assertSame(1, substr_count($this->view, 'id="'.$id.'"'));
        }
        self::assertStringContainsString("route('categories.all')", $this->view);
        self::assertStringContainsString("route('sellers')", $this->view);
        self::assertStringContainsString("route('search')", $this->view);
    }

    public function testHomepageAvoidsInlineStyleAndUnsafeConfiguredSliderLinks(): void
    {
        self::assertStringNotContainsString('style=', $this->view);
        self::assertStringNotContainsString('home_slider_links', $this->view);
        self::assertStringContainsString('prefers-reduced-motion:reduce', $this->css);
        self::assertStringContainsString('forced-colors:active', $this->css);
        self::assertStringContainsString('min-block-size:44px', $this->css);
    }

    public function testClassicHomepageSelectionUsesTheNewViewWithoutChangingOtherThemes(): void
    {
        $controller = file_get_contents($this->root.'/app/Http/Controllers/HomeController.php');
        self::assertStringContainsString("\$homepage === 'classic' ? 'frontend.classic.index_v2'", $controller);
        self::assertStringContainsString("'frontend.' . \$homepage . '.index'", $controller);
    }
}
