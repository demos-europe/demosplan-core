<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\StateProvider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use DemosEurope\DemosplanAddon\Contracts\CurrentUserInterface;
use demosplan\DemosPlanCoreBundle\Api\Statement\AccessChecker;
use demosplan\DemosPlanCoreBundle\ApiResources\StatementResource;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementService;
use demosplan\DemosPlanCoreBundle\Repository\StatementRepository;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Webmozart\Assert\Assert;

class StatementStateProvider implements ProviderInterface
{
    public function __construct(
        private readonly AccessChecker $accessChecker,
        private readonly CurrentUserInterface $currentUser,
        private readonly StatementRepository $statementRepository,
        private readonly StatementService $statementService,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        Assert::same($operation->getClass(), StatementResource::class);

        if (!$this->accessChecker->isAvailable()) {
            throw new AccessDeniedHttpException('Access denied: insufficient permissions to access statements');
        }

        if (isset($uriVariables['id'])) {
            return $this->provideSingle($uriVariables['id']);
        }

        return null;
    }

    private function provideSingle(string $id): ?StatementResource
    {
        try {
            $statement = $this->statementRepository->getEntityByIdentifier(
                $id,
                $this->accessChecker->getAccessConditions(),
                ['id']
            );
        } catch (InvalidArgumentException) {
            return null;
        }

        return StatementResource::fromEntity(
            $statement,
            $this->statementService->getProcessingStatus($statement),
            $this->currentUser->hasPermission('feature_read_source_statement_via_api'),
            $this->canReadFiles(),
            $this->accessChecker->hasAssessmentPermission()
        );
    }

    /**
     * Same permissions the legacy File resource type requires to read the file hash.
     */
    private function canReadFiles(): bool
    {
        return $this->currentUser->hasAnyPermissions(
            'area_admin_assessmenttable',
            'area_admin_original_statement_list',
            'area_admin_statement_list',
            'area_admin_import'
        );
    }
}
