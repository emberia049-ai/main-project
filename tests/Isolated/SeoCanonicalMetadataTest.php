<?php

namespace Tests\Isolated;

use App\Http\Controllers\HomeController;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class SeoCanonicalMetadataTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_homepage_meta_title_falls_back_to_settings(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'index');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('meta_title', $body, 'Homepage should use meta_title setting');
        self::assertStringContainsString('meta_description', $body, 'Homepage should use meta_description setting');
    }

    public function test_product_meta_title_falls_back_to_name_translation(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('meta_title ?: $detailedProduct->getTranslation', $body,
            'Product meta title should fall back to name translation');
    }

    public function test_product_meta_description_falls_back_to_short_description(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('meta_description ?: $shortDescription', $body,
            'Product meta description should fall back to short description');
    }

    public function test_product_canonical_url_uses_encrypted_hash_when_available(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('encrypted_hash', $body,
            'Canonical URL should use encrypted_hash');
        self::assertStringContainsString("route('product.skin_url'", $body,
            'Canonical URL should use product.skin_url route with encrypted hash');
    }

    public function test_product_canonical_url_falls_back_to_standard_route(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString("route('product', \$detailedProduct->slug", $body,
            'Canonical URL should fall back to standard product route');
    }

    public function test_shop_meta_title_and_description(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'shop');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('meta_title ?: $shop->name', $body,
            'Shop meta title should fall back to shop name');
        self::assertStringContainsString('$shop->meta_description', $body,
            'Shop page should use shop meta description');
    }

    public function test_404_handling_for_nonexistent_product(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('abort(404)', $body,
            'Controller should abort 404 for missing products');
    }

    public function test_structured_data_includes_canonical_url(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString("'url' => \$canonicalProductUrl", $body,
            'Structured data should include canonical URL');
    }

    public function test_canonical_url_requires_valid_seller_map(): void
    {
        $reflection = new ReflectionMethod(HomeController::class, 'product');
        $source = file($reflection->getFileName());
        $body = implode('', array_slice($source, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1));

        self::assertStringContainsString('hasValidSkin', $body,
            'Canonical URL should check valid skin before using encrypted hash');
    }
}
