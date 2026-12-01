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
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementInterface;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\ProcedureAccessEvaluator;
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
     * Only checks the procedure of the statement.
     */
    public function canAccessStatement(StatementInterface $statement): bool
    {
        return \in_array($statement->getProcedureId(), $this->getAllowedProcedureIds(), true);
    }
}
