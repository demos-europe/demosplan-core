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

use DemosEurope\DemosplanAddon\Contracts\CurrentUserInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\ProcedureInterface;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\ProcedureAccessEvaluator;
use demosplan\DemosPlanCoreBundle\Repository\StatementRepository;
use EDT\DqlQuerying\ConditionFactories\DqlConditionFactory;
use EDT\DqlQuerying\Contracts\ClauseFunctionInterface;
use Webmozart\Assert\Assert;

/**
 * Decides which statements the current user may access via the statement API.
 *
 * Shared by the legacy `StatementResourceType` and the API Platform based statement resource.
 */
class AccessChecker
{
    public function __construct(
        private readonly CurrentUserInterface $currentUser,
        private readonly CurrentProcedureService $currentProcedureService,
        private readonly ProcedureAccessEvaluator $procedureAccessEvaluator,
        private readonly DqlConditionFactory $conditionFactory,
        private readonly StatementRepository $statementRepository,
    ) {
    }

    /**
     * Mirrors StatementResourceType::isAvailable().
     */
    public function isAvailable(): bool
    {
        return $this->hasAssessmentPermission()
            || $this->currentUser->hasPermission('area_search_submitter_in_procedures');
    }

    public function hasAssessmentPermission(): bool
    {
        return $this->currentUser->hasAnyPermissions(
            'area_admin_assessmenttable',
            'feature_json_api_statement',
            // allow access for the consultation token admin list
            'area_admin_consultations'
        );
    }

    /**
     * The current procedure plus the procedures it grants segment access to, as far as the current
     * user may see them.
     *
     * @return list<string> empty if there is no current procedure
     */
    public function getAllowedProcedureIds(): array
    {
        $procedure = $this->currentProcedureService->getProcedure();
        if (!$procedure instanceof Procedure) {
            return [];
        }

        $configuredProcedures = array_filter(
            $procedure->getSettings()->getAllowedSegmentAccessProcedures()->getValues(),
            static fn (ProcedureInterface $configuredProcedure): bool => $configuredProcedure instanceof Procedure
        );

        $user = $this->currentUser->getUser();
        Assert::isInstanceOf($user, User::class);

        $allowedProcedureIds = $this->procedureAccessEvaluator->filterNonOwnedProcedureIds(
            $user,
            ...$configuredProcedures
        );
        $allowedProcedureIds[] = $procedure->getId();

        return array_values($allowedProcedureIds);
    }

    /**
     * Conditions a statement must fulfill to be accessible by the current user: it is not deleted,
     * neither a cluster member nor a segment, and belongs to an accessible procedure.
     *
     * @param list<string> $pathPrefix          path from the entity the conditions are applied to
     *                                          to the statement, e.g. `['statement']` for an
     *                                          attachment; empty if the statement is queried itself
     * @param bool         $allowOriginals      whether original statements (statements without
     *                                          an original) are accessible too
     * @param bool         $includePlaceholders whether placeholders left behind by moved
     *                                          statements are accessible too
     *
     * @return list<ClauseFunctionInterface<bool>>
     */
    public function getAccessConditions(array $pathPrefix = [], bool $allowOriginals = false, bool $includePlaceholders = false): array
    {
        $allowedProcedureIds = $this->getAllowedProcedureIds();
        if ([] === $allowedProcedureIds) {
            return [$this->conditionFactory->false()];
        }

        $conditions = [
            // Statement resources can never be deleted
            $this->conditionFactory->propertyHasValue(false, [...$pathPrefix, 'deleted']),
            // cluster members are not accessible on their own
            $this->conditionFactory->propertyIsNull([...$pathPrefix, 'headStatement', 'id']),
            $this->conditionFactory->propertyHasAnyOfValues($allowedProcedureIds, [...$pathPrefix, 'procedure', 'id']),
            // filter out segments
            $this->conditionFactory->propertyIsNull([...$pathPrefix, 'parentStatementOfSegment']),
        ];
        if (!$includePlaceholders) {
            // statement placeholders are not considered actual statement resources, unless the
            // read-only Stellungnahmeliste explicitly asked to include them
            $conditions[] = $this->conditionFactory->propertyIsNull([...$pathPrefix, 'movedStatement']);
        }
        if (!$allowOriginals) {
            // Normally the path to the relationship would suffice for a NULL check, but the ES
            // provides the 'original.id' path only hence we need the path to the ID to support
            // ES queries beside Doctrine.
            $conditions[] = $this->conditionFactory->propertyIsNotNull([...$pathPrefix, 'original', 'id']);
        }

        return $conditions;
    }

    /**
     * Checks the statement with the given ID against {@link getAccessConditions()}.
     *
     * Works on the ID, so a statement can be rejected before it is loaded (and, for example,
     * reported as viewed).
     */
    public function canAccessStatement(string $statementId): bool
    {
        $conditions = $this->getAccessConditions();
        $conditions[] = $this->conditionFactory->propertyHasValue($statementId, ['id']);

        return [] !== $this->statementRepository->getEntities($conditions, [], 0, 1);
    }
}
