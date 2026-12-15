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

use demosplan\DemosPlanCoreBundle\Twig\Extension\SpacelessExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Base\UnitTestCase;
use Twig\Environment;

class SpacelessExtensionTest extends UnitTestCase
{
    /** @var SpacelessExtension|null */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = new SpacelessExtension();
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function contentProvider(): array
    {
        return [
            'whitespace between tags' => ["<div>\n    <strong>foo</strong>\n</div>", '<div><strong>foo</strong></div>'],
            'text whitespace kept'    => ['<p>foo  bar</p>', '<p>foo  bar</p>'],
            'surrounding whitespace'  => ["  \n<p>foo</p>\n  ", '<p>foo</p>'],
            'null'                    => [null, ''],
        ];
    }

    #[DataProvider('contentProvider')]
    public function testSpaceless(?string $content, string $expected): void
    {
        self::assertSame($expected, $this->sut->spaceless($content));
    }

    public function testTemplatesUseThisFilterInsteadOfTheDeprecatedOne(): void
    {
        $twig = self::getContainer()->get(Environment::class);
        $filter = $twig->getFilter('spaceless');

        self::assertNotNull($filter);
        self::assertFalse($filter->isDeprecated());

        $template = $twig->createTemplate("{% apply spaceless %}<ul>\n  <li>a</li>\n</ul>{% endapply %}");
        self::assertSame('<ul><li>a</li></ul>', $template->render());
    }
}
