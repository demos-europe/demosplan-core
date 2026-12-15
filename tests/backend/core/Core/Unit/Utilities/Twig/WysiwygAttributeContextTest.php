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
use demosplan\DemosPlanCoreBundle\Twig\Extension\WysiwygExtension;
use demosplan\DemosPlanCoreBundle\Utilities\DemosPlanPath;
use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * The wysiwyg filter returns HTML marked as safe, which does not escape quotes for attribute values.
 */
class WysiwygAttributeContextTest extends TestCase
{
    public function testWysiwygIsEscapedInsideHtmlTags(): void
    {
        $root = DemosPlanPath::getRootPath();
        $templateDirs = array_merge([$root.'templates'], glob($root.'projects/*/templates', GLOB_ONLYDIR) ?: []);

        $violations = [];
        foreach ($templateDirs as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!str_ends_with($file->getFilename(), '.twig')) {
                    continue;
                }
                $source = file_get_contents($file->getPathname());
                foreach ($this->findUnescapedAttributeUses($source) as $line) {
                    $violations[] = substr($file->getPathname(), strlen($root)).':'.$line;
                }
            }
        }

        self::assertSame([], $violations, 'Use |plaintext or append |e(\'html_attr\') to |wysiwyg inside HTML tags');
    }

    public function testDetectsUnescapedAttributeUse(): void
    {
        self::assertSame([3], $this->findUnescapedAttributeUses("<p>{{ a|wysiwyg }}</p>\n<a\n title=\"{{ b|wysiwyg }}\">"));
        self::assertSame([], $this->findUnescapedAttributeUses('<a title="{{ b|wysiwyg|e(\'html_attr\') }}">{{ b|wysiwyg }}</a>'));
    }

    /**
     * @throws \Twig\Error\Error
     */
    public function testQuoteInTitleCannotLeaveAttribute(): void
    {
        $sanitizer = $this->createMock(HTMLSanitizer::class);
        $sanitizer->method('wysiwygFilter')->willReturnArgument(0);
        $twig = new Environment(new ArrayLoader([
            'toc.html.twig' => '<button aria-label="{{ title|plaintext }}"></button>',
        ]));
        $twig->addExtension(new WysiwygExtension($this->createMock(ContainerInterface::class), $sanitizer));

        self::assertSame(
            '<button aria-label="x&quot; :data-a=&quot;1"></button>',
            $twig->render('toc.html.twig', ['title' => 'x" :data-a="1'])
        );
        self::assertSame(
            '<button aria-label="&quot;test&quot;"></button>',
            $twig->render('toc.html.twig', ['title' => '<p>&quot;test&quot;</p>'])
        );
    }

    /**
     * @return list<int> line numbers of wysiwyg output inside an HTML tag without subsequent escaping
     */
    private function findUnescapedAttributeUses(string $source): array
    {
        preg_match_all('/\{\{(?:(?!}}).)*?\|\s*wysiwyg\b(?:(?!}}).)*}}/s', $source, $matches, PREG_OFFSET_CAPTURE);

        $lines = [];
        foreach ($matches[0] as [$expression, $offset]) {
            if (preg_match('/\|\s*wysiwyg\b.*\|\s*e(scape)?\b/s', $expression)) {
                continue;
            }
            $before = preg_replace('/\{\{.*?}}|\{%.*?%}|\{#.*?#}/s', '', substr($source, 0, $offset));
            $lastTagOpen = strrpos($before, '<');
            $lastTagClose = strrpos($before, '>');
            if (false !== $lastTagOpen && (false === $lastTagClose || $lastTagOpen > $lastTagClose)) {
                $lines[] = substr_count($source, "\n", 0, $offset) + 1;
            }
        }

        return $lines;
    }
}
