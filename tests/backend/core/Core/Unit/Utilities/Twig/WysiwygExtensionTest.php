<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Unit\Utilities\Twig;

use demosplan\DemosPlanCoreBundle\Services\HTMLSanitizer;
use demosplan\DemosPlanCoreBundle\Twig\Extension\WysiwygExtension;
use Exception;
use Tests\Base\UnitTestCase;
use Twig\TwigFilter;

/**
 * Teste WysiwygExtension
 * Class WysiwygExtensionTest.
 *
 * @group UnitTest
 */
class WysiwygExtensionTest extends UnitTestCase
{
    /**
     * @var WysiwygExtension
     */
    private $twigExtension;

    public function setUp(): void
    {
        parent::setUp();

        $this->twigExtension = new WysiwygExtension(self::getContainer(), self::getContainer()->get(HTMLSanitizer::class));
    }

    public function testGetFilters()
    {
        try {
            $result = $this->twigExtension->getFilters();
            static::assertTrue(is_array($result) && isset($result[0]));
            static::assertInstanceOf(TwigFilter::class, $result[0]);
            static::assertSame('wysiwyg', $result[0]->getName());
        } catch (Exception $e) {
            static::assertTrue(false);

            return;
        }
    }

    public function testWysiwyg(): void
    {
        static::assertSame('', $this->twigExtension->wysiwygFilter(''));
        static::assertSame('', $this->twigExtension->wysiwygFilter(null));
        static::assertSame('', $this->twigExtension->wysiwygFilter(false));

        $wellFormed = [
            '<p></p>',
            '<p>Withtext</p>',
            '<p class="something">Withtext</p>',
            '<p><u>u</u><i>i</i><strike>s</strike><strong>b</strong><em>e</em><span>t</span><b>b</b><sup>1</sup></p>',
            '<ul><li>one</li></ul><ol><li>two</li></ol>',
            '<del>Withtext</del>',
            '<ins>Withtext</ins>',
            '<mark>Withtext</mark>',
            '<s>Withtext</s>',
            '<dp-obscure>Withtext</dp-obscure>',
            '<table><tr><td>t</td></tr></table>',
            '<a href="https://example.com" target="_blank" rel="noreferrer noopener">l</a>',
        ];
        foreach ($wellFormed as $text) {
            static::assertSame($text, $this->twigExtension->wysiwygFilter($text, ['dp-obscure']));
        }
    }

    public function testDisallowedTagsAreRemoved(): void
    {
        static::assertSame('<p>xalert(1)</p>', $this->twigExtension->wysiwygFilter('<p>x<script>alert(1)</script></p>'));
    }

    public function testFrameworkDirectiveAttributesAreRemoved(): void
    {
        $text = '<span :data-a="7*7" v-bind:title="b" v-on:mouseenter="c" @focus="d" #slot="e" onclick="f" class="k">x</span>';

        static::assertSame('<span class="k">x</span>', $this->twigExtension->wysiwygFilter($text));
    }

    public function testScriptUrlsAreRemoved(): void
    {
        static::assertSame('<a>x</a>', $this->twigExtension->wysiwygFilter('<a href="javascript:alert(1)">x</a>'));
    }

    public function testLinkRelIsKept(): void
    {
        $text = '<a href="https://example.com" rel="noopener noreferrer nofollow">l</a>';

        static::assertSame($text, $this->twigExtension->wysiwygFilter($text));
    }

    public function testEmbeddedImagesAreKeptOnlyForImageContent(): void
    {
        $png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

        static::assertSame('<img src="'.$png.'" alt="x" />', $this->twigExtension->wysiwygFilter('<img src="'.$png.'" alt="x">', ['img']));
        static::assertSame('', $this->twigExtension->wysiwygFilter('<img src="data:text/html;base64,PHNjcmlwdD4=" alt="x">', ['img']));
        static::assertSame('<a>x</a>', $this->twigExtension->wysiwygFilter('<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>'));
    }

    public function testAccessibilityAndTestAttributesAreKept(): void
    {
        $text = '<a class="o-link--default" aria-label="Terms" data-cy="terms" href="/x"><i class="fa fa-external-link" aria-hidden="true"></i> label</a>';

        static::assertSame($text, $this->twigExtension->wysiwygFilter($text));
    }

    public function testAdditionalTags(): void
    {
        static::assertSame('<p><img src="/file/abc" alt="abc" /></p>', $this->twigExtension->wysiwygFilter('<p><img src="/file/abc">', ['img']));
        static::assertSame('<h2>Title</h2>', $this->twigExtension->wysiwygFilter('<h2>Title</h2>', ['h2']));
    }

    public function testTrustedMarkupCanSkipPurifying(): void
    {
        $text = 'noch <input class="o-char-count" disabled value="5" id="counter"> Zeichen';

        static::assertSame($text, $this->twigExtension->wysiwygFilter($text, ['input'], false));
        static::assertSame('noch  Zeichen', $this->twigExtension->wysiwygFilter($text, ['input']));
    }

    public function testName()
    {
        $result = $this->twigExtension->getName();
        static::assertTrue('wysiwyg_extension' === $result);
    }
}
