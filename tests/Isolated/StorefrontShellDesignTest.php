<?php

namespace Tests\Isolated;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use PHPUnit\Framework\TestCase;

class StorefrontShellDesignTest extends TestCase
{
    private string $root;
    private string $nav;
    private string $productCard;
    private string $liveProductCard;
    private string $liveHomepage;
    private string $customerFooter;
    private string $sellerFooter;
    private string $css;
    private string $tokens;
    private string $components;
    private string $equipmentFamilyGrid;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
        $this->nav = file_get_contents($this->root.'/resources/views/frontend/inc/nav.blade.php');
        $this->productCard = file_get_contents($this->root.'/resources/views/frontend/classic/partials/product_box_1.blade.php');
        $this->liveProductCard = file_get_contents($this->root.'/resources/views/frontend/megamart/partials/product_box_1.blade.php');
        $this->liveHomepage = file_get_contents($this->root.'/resources/views/frontend/megamart/index.blade.php');
        if (file_exists($this->root.'/resources/views/frontend/megamart/partials/precision_intro.blade.php')) {
            $this->liveHomepage .= "\n".file_get_contents($this->root.'/resources/views/frontend/megamart/partials/precision_intro.blade.php');
        }
        $this->customerFooter = file_get_contents($this->root.'/resources/views/frontend/inc/customer_footer.blade.php');
        $this->sellerFooter = file_get_contents($this->root.'/resources/views/frontend/inc/seller_footer.blade.php');
        $this->css = file_get_contents($this->root.'/public/assets/css/bighouz-design-system.css');
        $this->tokens = file_get_contents($this->root.'/public/assets/css/bighouz-design-tokens.css');
        $this->components = file_get_contents($this->root.'/public/assets/css/bighouz-design-components.css');
        $this->equipmentFamilyGrid = file_get_contents($this->root.'/resources/js/components/catalog/EquipmentFamilyGrid.vue');
    }

    public function testHeaderUsesSemanticSearchAndNativeActions(): void
    {
        self::assertStringContainsString('<header class="bh-site-header">', $this->nav);
        self::assertSame(2, substr_count($this->nav, 'role="search"'));
        self::assertStringContainsString('name="keyword"', $this->nav);
        self::assertStringContainsString('bh-header-search__lead', $this->nav);
        self::assertStringNotContainsString('name="category_id"', $this->nav);
        self::assertStringContainsString('type="button" aria-label="{{ translate(\'Open cart\') }}"', $this->nav);
        self::assertStringContainsString('class="bh-icon-button menu-icon', $this->nav);
    }

    public function testPrimaryNavigationHasGroundedDestinationsInsteadOfDeadLinks(): void
    {
        $start = strpos($this->nav, '<nav class="bh-primary-nav"');
        $end = strpos($this->nav, '</nav>', $start);
        self::assertNotFalse($start);
        self::assertNotFalse($end);
        $primaryNav = substr($this->nav, $start, $end - $start);

        self::assertStringNotContainsString('href="#"', $primaryNav);
        foreach (["route('products.category', \$header_category->slug)", "route('brands.all')", "route('flash-deals')"] as $route) {
            self::assertStringContainsString($route, $primaryNav);
        }
    }

    public function testDesktopHeaderUsesOneAlignedShellAndExplicitLayoutContract(): void
    {
        self::assertSame(2, substr_count($this->nav, 'bh-header-shell'));
        self::assertStringContainsString('bh-utility-bar__inner', $this->nav);
        self::assertStringContainsString('bh-site-header__main', $this->nav);
        self::assertStringContainsString('bh-site-header__brand', $this->nav);
        self::assertStringContainsString('bh-site-header__search', $this->nav);
        self::assertStringContainsString('bh-site-header__tools', $this->nav);
        self::assertStringContainsString('bh-primary-nav__inner', $this->nav);
        self::assertStringContainsString('bh-primary-nav__utility', $this->nav);
        self::assertStringContainsString('bh-primary-nav__deal', $this->nav);
        self::assertStringNotContainsString(".font-family-text{", $this->nav);

        self::assertStringContainsString('--bh-shell: 80rem', $this->tokens);
        self::assertStringContainsString('--bh-header-utility: 36px', $this->tokens);
        self::assertStringContainsString('--bh-header-main: 76px', $this->tokens);
        self::assertStringContainsString('--bh-header-nav: 48px', $this->tokens);
        self::assertStringContainsString('--bh-gradient-action: linear-gradient(135deg, #b00860 0%, #9a0754 52%, #742b70 100%)', $this->tokens);
        self::assertStringContainsString('--bh-spec-lavender: #f6f2fb', $this->tokens);
        self::assertStringContainsString('--bh-spec-industrial-navy: #091b33', $this->tokens);
        self::assertStringContainsString('--bh-spec-purple-700: #742b70', $this->tokens);
        self::assertStringContainsString('background:var(--bh-gradient-action)!important', $this->css);
        self::assertStringContainsString('.bh-utility-bar__inner{min-height:32px', $this->css);
        self::assertStringContainsString('.bh-primary-nav{min-width:0;border-top:1px solid var(--bh-border)}', $this->css);
    }

    public function testOnlyCanonicalMobileNavigationRemains(): void
    {
        $layout = file_get_contents($this->root.'/resources/views/frontend/layouts/app.blade.php');

        self::assertStringContainsString('modern-mobile-bottom-nav', $layout);
        self::assertStringNotContainsString('<div class="bottom-nav">', $this->nav);
        self::assertStringNotContainsString('id="preloader"', $this->nav);
        self::assertStringNotContainsString('id="content" style="display: none;"', $this->nav);
        self::assertStringNotContainsString('mir-s3-cdn-cf.behance.net', $this->nav);
    }

    public function testProductCardUsesSemanticContainerAndNativeCommerceButtons(): void
    {
        self::assertStringContainsString('<article class="aiz-card-box', $this->productCard);
        self::assertStringContainsString('bh-product-card__media', $this->productCard);
        self::assertStringContainsString('bh-product-card__price', $this->productCard);
        self::assertStringNotContainsString('href="javascript:void(0)"', $this->productCard);
        self::assertStringNotContainsString('style=', $this->productCard);
        self::assertGreaterThanOrEqual(4, substr_count($this->productCard, '<button type="button"'));
        foreach (['Add to wishlist', 'Add to compare', 'Add to Cart', 'Place Bid'] as $label) {
            self::assertStringContainsString("translate('{$label}')", $this->productCard);
        }
    }

    public function testFootersExposeRealDestinationsAndHonestUpdatesAction(): void
    {
        foreach ([$this->customerFooter, $this->sellerFooter] as $footer) {
            self::assertStringContainsString('bh-site-footer', $footer);
            self::assertStringNotContainsString('href="#"', $footer);
            self::assertStringContainsString("route('products.category', \$category->slug)", $footer);
            self::assertStringContainsString('mailto:info@bighouz.com?subject=Bighouz%20marketplace%20updates', $footer);
            self::assertStringNotContainsString('type="email"', $footer);
        }
    }

    public function testMegamartRuntimeCardUsesTheCanonicalComponentContract(): void
    {
        self::assertStringContainsString('<article class="aiz-card-box', $this->liveProductCard);
        self::assertStringContainsString('product-card bh-product-card', $this->liveProductCard);
        self::assertStringContainsString('bh-product-card__media', $this->liveProductCard);
        self::assertStringContainsString('bh-product-card__body', $this->liveProductCard);
        self::assertStringContainsString('bh-product-card__cart', $this->liveProductCard);
        self::assertStringContainsString('aria-label="{{ translate(\'Add to Cart\') }}"', $this->liveProductCard);
        self::assertStringContainsString('@disabled($seller_imported_flag !== 0)', $this->liveProductCard);
        self::assertStringNotContainsString('<style>', $this->liveProductCard);
        self::assertStringNotContainsString('style=', $this->liveProductCard);
    }

    public function testMegamartRuntimeHomepageUsesTheDiscoveryHero(): void
    {
        foreach (['bh-equipment-hero', 'bh-home-title', 'bh-equipment-hero__visual', 'bh-equipment-guide', 'bh-buying-strip'] as $contract) {
            self::assertStringContainsString($contract, $this->liveHomepage);
        }
        self::assertStringContainsString("static_asset('assets/img/precision/growatt_6kw.webp')", $this->liveHomepage);
        self::assertStringContainsString("route('categories.all')", $this->liveHomepage);
        self::assertStringContainsString("route('brands.all')", $this->liveHomepage);
        self::assertStringNotContainsString('static.vecteezy.com', $this->liveHomepage);
        self::assertStringNotContainsString('litech.com.pk/wp-content', $this->liveHomepage);
        self::assertStringNotContainsString('7-Day Easy Returns', $this->liveHomepage);
        self::assertStringNotContainsString('100% Genuine Products', $this->liveHomepage);
    }

    public function testMegamartHomepageUsesCompactCategoryAndProductSections(): void
    {
        $productSection = file_get_contents($this->root.'/resources/views/frontend/megamart/partials/toggle_tabs.blade.php');

        self::assertStringContainsString('bh-family-section', $this->liveHomepage);
        self::assertStringContainsString('bh-family-grid', $this->liveHomepage);
        self::assertStringContainsString('bh-family-tile', $this->liveHomepage);
        self::assertStringContainsString('bh-product-section', $productSection);
        self::assertStringContainsString('New arrivals', $productSection);
        self::assertStringContainsString("route('search', ['sort_by' => 'newest'])", $productSection);
        self::assertStringContainsString('.product-custom-col{flex:0 0 20%!important', $this->css);
        self::assertStringContainsString('.bh-product-card__media{aspect-ratio:1.18/1!important', $this->css);
    }

    public function testCanonicalLayerDefinesShellCardAndFooterComponents(): void
    {
        foreach (['.bh-site-header', '.bh-header-search', '.bh-mobile-header', '.bh-product-card', '.bh-site-footer', '.bh-footer-cta'] as $selector) {
            self::assertStringContainsString($selector, $this->css);
        }
        self::assertStringContainsString('@media(max-width:1199.98px)', $this->css);
        self::assertStringContainsString('@media (forced-colors:active)', $this->css);
    }

    public function testEquipmentFamilyGridUsesSharedTokenizedComponentsAndStates(): void
    {
        foreach (['bh-equipment-families', 'bh-card bh-card--interactive bh-family-card', 'bh-btn bh-btn--secondary', 'role="status"'] as $contract) {
            self::assertStringContainsString($contract, $this->equipmentFamilyGrid);
        }
        self::assertStringNotContainsString('<style scoped>', $this->equipmentFamilyGrid);
        self::assertStringNotContainsString('#13263c', strtolower($this->equipmentFamilyGrid));
        foreach (['.bh-equipment-families__grid', '.bh-family-card__art', 'prefers-reduced-motion: reduce', 'forced-colors: active', 'max-width: 22.5rem'] as $contract) {
            self::assertStringContainsString($contract, $this->components);
        }
    }

    public function testChangedBladeTemplatesCompile(): void
    {
        $compiler = new BladeCompiler(new Filesystem(), sys_get_temp_dir());

        foreach ([$this->nav, $this->productCard, $this->liveProductCard, $this->liveHomepage, $this->customerFooter, $this->sellerFooter] as $template) {
            $compiled = $compiler->compileString($template);
            self::assertNotSame('', trim($compiled));
            self::assertStringNotContainsString('@if', $compiled);
            self::assertStringNotContainsString('@foreach', $compiled);
        }
    }
}
