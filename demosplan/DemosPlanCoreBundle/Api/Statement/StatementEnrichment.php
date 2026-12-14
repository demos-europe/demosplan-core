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

use demosplan\DemosPlanCoreBundle\Entity\EntitySyncLink;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementService;
use demosplan\DemosPlanCoreBundle\Repository\EntitySyncLinkRepository;
use demosplan\DemosPlanCoreBundle\Repository\ProcedureCoupleTokenRepository;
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
        private readonly EntitySyncLinkRepository $entitySyncLinkRepository,
        private readonly ProcedureCoupleTokenRepository $procedureCoupleTokenRepository,
        private readonly CurrentProcedureService $currentProcedureService,
    ) {
    }

    /**
     * @param list<Statement> $statements
     *
     * @return array<string, StatementExtras> keyed by statement id
     */
    public function forStatements(array $statements): array
    {
        $statementIds = array_map(static fn (Statement $statement): string => $statement->getId(), $statements);
        $segmentCounts = $this->getSegmentCounts($statementIds);
        $synchronizedIds = $this->getSynchronizedIds($statementIds);

        $extrasByStatementId = [];
        foreach ($statementIds as $statementId) {
            $segmentCount = $segmentCounts[$statementId] ?? ['total' => 0, 'solved' => 0];
            $extrasByStatementId[$statementId] = new StatementExtras(
                StatementService::getProcessingStatusFromCount($segmentCount),
                $segmentCount['total'],
                isset($synchronizedIds[$statementId])
            );
        }

        return $extrasByStatementId;
    }

    /**
     * One query for all given statements.
     *
     * @param list<string> $statementIds
     *
     * @return array<string, array{total: int, solved: int}> keyed by statement id, statements
     *                                                       without segments are missing
     */
    private function getSegmentCounts(array $statementIds): array
    {
        return $this->segmentRepository->getSegmentSolvedCountsForStatementIds($statementIds);
    }

    /**
     * As in 2.0, only a source procedure that is coupled to another procedure knows which of its
     * statements are synchronized. One query for all given statements.
     *
     * @param list<string> $statementIds
     *
     * @return array<string, true> the synchronized statement ids as keys, empty if the current
     *                             procedure is not a coupled source procedure
     */
    private function getSynchronizedIds(array $statementIds): array
    {
        $procedure = $this->currentProcedureService->getProcedure();
        if (!$procedure instanceof Procedure
            || [] === $statementIds
            || null === $this->procedureCoupleTokenRepository->getTokenForCoupledProcedure($procedure)) {
            return [];
        }

        $links = $this->entitySyncLinkRepository->findBy(['class' => Statement::class, 'sourceId' => $statementIds]);

        return array_fill_keys(
            array_map(static fn (EntitySyncLink $link): string => $link->getSourceId(), $links),
            true
        );
    }
}
