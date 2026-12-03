<?php

namespace Tests\Isolated;

use App\Services\SupportRichText;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\TestCase;

class SupportRichTextConservationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository(['app' => ['locale' => 'en']]));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $translator = new Translator(new ArrayLoader(), 'en');
        $this->app->instance('translator', $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        $this->app->flush();
        Application::setInstance(null);
        parent::tearDown();
    }

    public function test_clean_removes_disallowed_tags(): void
    {
        $service = new SupportRichText();

        $input = '<script>alert("xss")</script><p>Hello <b>bold</b> and <i>italic</i></p><img src="x">';
        $output = $service->clean($input);

        self::assertStringNotContainsString('<script>', $output);
        self::assertStringNotContainsString('<img', $output);
        self::assertStringContainsString('<p>', $output);
        self::assertStringContainsString('<b>bold</b>', $output);
        self::assertStringContainsString('<i>italic</i>', $output);
    }

    public function test_clean_allows_allowed_tags(): void
    {
        $service = new SupportRichText();

        $input = '<p>Paragraph</p><br/><b>Bold</b><i>Italic</i><u>Underline</u><ul><li>Item</li></ul><ol><li>Ordered</li></ol><blockquote>Quote</blockquote>';
        $output = $service->clean($input);

        self::assertStringContainsString('<p>Paragraph</p>', $output);
        self::assertStringContainsString('<br />', $output);
        self::assertStringContainsString('<b>Bold</b>', $output);
        self::assertStringContainsString('<i>Italic</i>', $output);
        self::assertStringContainsString('<u>Underline</u>', $output);
        self::assertStringContainsString('<ul><li>Item</li></ul>', $output);
        self::assertStringContainsString('<ol><li>Ordered</li></ol>', $output);
        self::assertStringContainsString('<blockquote>Quote</blockquote>', $output);
    }

    public function test_clean_handles_empty_input(): void
    {
        $service = new SupportRichText();

        $output = $service->clean('');
        self::assertSame('', $output);

        $output = $service->clean(null);
        self::assertSame('', $output);
    }

    public function test_render_returns_html_string(): void
    {
        $service = new SupportRichText();

        $input = '<p>Test</p>';
        $result = $service->render($input);

        self::assertInstanceOf(\Illuminate\Support\HtmlString::class, $result);
        self::assertSame('<p>Test</p>', (string) $result);
    }

    public function test_render_handles_unsafe_html(): void
    {
        $service = new SupportRichText();

        $input = '<script>alert(1)</script><p>Safe</p>';
        $result = $service->render($input);

        self::assertInstanceOf(\Illuminate\Support\HtmlString::class, $result);
        self::assertStringNotContainsString('<script>', (string) $result);
        self::assertStringContainsString('<p>Safe</p>', (string) $result);
    }
}
