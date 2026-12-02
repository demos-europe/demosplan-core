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

use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementService;
use demosplan\DemosPlanCoreBundle\Repository\SegmentRepository;

/**
 * Calculates the fields of a statement that are not stored on it and have to be worked out from
 * its segments. They are loaded for all statements at once (one query), not once per statement.
 *
 * Only calculates; putting the values onto the resource is up to the caller.
 */
final class StatementEnrichment
{
    public function __construct(
        private readonly SegmentRepository $segmentRepository,
    ) {
    }

    /**
     * @param list<Statement> $statements
     *
     * @return array<string, StatementExtras> keyed by statement id
     */
    public function forStatements(array $statements): array
    {
        $ids = array_map(static fn (Statement $statement): string => $statement->getId(), $statements);
        $counts = $this->segmentRepository->getSegmentSolvedCountsForStatementIds($ids);

        $extras = [];
        foreach ($ids as $id) {
            $total = $counts[$id]['total'] ?? 0;
            $solved = $counts[$id]['solved'] ?? 0;
            $extras[$id] = new StatementExtras(StatementService::getProcessingStatusFromCount(['total' => $total, 'solved' => $solved]), $total);
        }

        return $extras;
    }
}
