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

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Twig deprecated its own spaceless filter; this one keeps its behaviour and takes precedence over it.
 */
class SpacelessExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('spaceless', $this->spaceless(...), ['pre_escape' => 'html', 'is_safe' => ['html']]),
        ];
    }

    public function spaceless(?string $content): string
    {
        return trim(preg_replace('/>\s+</', '><', $content ?? ''));
    }
}
