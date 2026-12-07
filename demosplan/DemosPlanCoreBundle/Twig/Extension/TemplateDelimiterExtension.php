<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Twig\Extension;

use demosplan\DemosPlanCoreBundle\Twig\NodeVisitor\TemplateDelimiterNodeVisitor;
use Twig\Extension\AbstractExtension;

/**
 * Keeps html-escaped output from being read as client-side template interpolation.
 */
class TemplateDelimiterExtension extends AbstractExtension
{
    private const ZERO_WIDTH_SPACE = "\u{200B}";

    public function getNodeVisitors(): array
    {
        return [new TemplateDelimiterNodeVisitor()];
    }

    /**
     * Separates consecutive opening braces with a zero-width space.
     * Markup is left untouched, as it is trusted template output.
     */
    public static function escapeDelimiters(mixed $value): mixed
    {
        if (!is_string($value) || !str_contains($value, '{{')) {
            return $value;
        }

        return preg_replace('/\{(?=\{)/', '{'.self::ZERO_WIDTH_SPACE, $value);
    }
}
