<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Unit\Utilities\Twig;

use demosplan\DemosPlanCoreBundle\Services\HTMLSanitizer;
use demosplan\DemosPlanCoreBundle\Twig\Extension\ResponsiveExtension;
use demosplan\DemosPlanCoreBundle\Twig\Extension\TemplateDelimiterExtension;
use demosplan\DemosPlanCoreBundle\Twig\Extension\WysiwygExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class TemplateDelimiterExtensionTest extends TestCase
{
    private const ZWSP = "\u{200B}";

    private function render(string $template, array $context = [], string $name = 'test.html.twig'): string
    {
        $twig = new Environment(new ArrayLoader([$name => $template]), ['autoescape' => 'name']);
        $twig->addExtension(new TemplateDelimiterExtension());

        return $twig->render($name, $context);
    }

    public static function escapedOutputProvider(): array
    {
        return [
            'autoescaped variable'  => ['<span>{{ value }}</span>', '<span>{'.self::ZWSP.'{ 7*7 }}</span>'],
            'explicit escape'       => ['{{ value|e }}', '{'.self::ZWSP.'{ 7*7 }}'],
            'explicit html escape'  => ['{{ value|escape("html") }}', '{'.self::ZWSP.'{ 7*7 }}'],
            'ternary branch'        => ['{{ true ? value : "x" }}', '{'.self::ZWSP.'{ 7*7 }}'],
            'attribute value'       => ['<a title="{{ value }}"></a>', '<a title="{'.self::ZWSP.'{ 7*7 }}"></a>'],
        ];
    }

    #[DataProvider('escapedOutputProvider')]
    public function testEscapedOutputHasNoAdjacentOpeningBraces(string $template, string $expected): void
    {
        self::assertSame($expected, $this->render($template, ['value' => '{{ 7*7 }}']));
    }

    public function testRepeatedBracesAreAllSeparated(): void
    {
        $result = $this->render('{{ value }}', ['value' => '{{{a}}}']);

        self::assertStringNotContainsString('{{', $result);
        self::assertSame('{'.self::ZWSP.'{'.self::ZWSP.'{a}}}', $result);
    }

    public function testOtherOutputIsUnchanged(): void
    {
        self::assertSame('&lt;b&gt;{a} } {&quot;b&quot;:1}', $this->render('{{ value }}', ['value' => '<b>{a} } {"b":1}']));
        self::assertSame('{{ raw }}', $this->render('{{ value|raw }}', ['value' => '{{ raw }}']));
        self::assertSame('{{ x }}', $this->render('{% verbatim %}{{ x }}{% endverbatim %}'));
        self::assertSame(str_repeat('\\u007B', 2), $this->render('{{ value|e("js") }}', ['value' => '{{']));
    }

    public function testTextTemplatesAreNotEscaped(): void
    {
        self::assertSame('{{ 7*7 }}', $this->render('{{ value }}', ['value' => '{{ 7*7 }}'], 'mail.txt.twig'));
    }

    public function testResponsiveOutputHasNoAdjacentOpeningBraces(): void
    {
        $twig = new Environment(new ArrayLoader([]));
        $extension = new ResponsiveExtension($this->createMock(ContainerInterface::class), new NullLogger());

        self::assertSame('&lt;b&gt;{'.self::ZWSP.'{ 7*7 }}', $extension->responsiveFilter($twig, '<b>{{ 7*7 }}'));
    }

    public function testWysiwygOutputHasNoAdjacentOpeningBraces(): void
    {
        $sanitizer = $this->createMock(HTMLSanitizer::class);
        $sanitizer->method('wysiwygFilter')->willReturnArgument(0);
        $extension = new WysiwygExtension($this->createMock(ContainerInterface::class), $sanitizer);

        self::assertSame('<p>{'.self::ZWSP.'{ 7*7 }}</p>', $extension->wysiwygFilter('<p>{{ 7*7 }}</p>'));
    }
}
