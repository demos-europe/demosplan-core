<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Twig\Extension;

use demosplan\DemosPlanCoreBundle\Services\HTMLSanitizer;
use Psr\Container\ContainerInterface;
use Twig\TwigFilter;

/**
 * Wysiwyg-Editor.
 *
 * The purifier keeps only known elements and attributes; new ones must be allowed in HTMLSanitizer::createPurifierConfig().
 */
class WysiwygExtension extends ExtensionBase
{
    public function __construct(ContainerInterface $container, private readonly HTMLSanitizer $htmlSanitizer)
    {
        parent::__construct($container);
    }

    /* (non-PHPdoc)
     * @see Twig_Extension::getFilters()
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('wysiwyg', $this->wysiwygFilter(...), ['is_safe' => ['html']]),
            new TwigFilter('plaintext', $this->plaintextFilter(...)),
        ];
    }

    /**
     * HTML-Filter fuer Eingaben aus dem WYSIWYG-Editor.
     *
     * @param string $text
     * @param array  $additionalAllowedTags
     * @param bool   $purify                only pass false for trusted UI markup (e.g. form elements) that the purifier would remove
     *
     * @return string
     */
    public function wysiwygFilter($text, $additionalAllowedTags = [], $purify = true)
    {
        return TemplateDelimiterExtension::escapeDelimiters(
            $this->htmlSanitizer->wysiwygFilter($text, $additionalAllowedTags, $purify)
        );
    }

    /**
     * Text without markup for attribute values; Twig autoescaping escapes the result once.
     */
    public function plaintextFilter(?string $text): string
    {
        return html_entity_decode(strip_tags($text ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
