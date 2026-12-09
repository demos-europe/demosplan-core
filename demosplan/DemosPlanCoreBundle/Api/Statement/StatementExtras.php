<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\Statement;

/**
 * The calculated fields of a statement, see {@see StatementEnrichment}.
 */
final class StatementExtras
{
    public function __construct(
        public readonly string $status,
        public readonly int $segmentsCount,
        public readonly bool $synchronized = false,
    ) {
    }
}
