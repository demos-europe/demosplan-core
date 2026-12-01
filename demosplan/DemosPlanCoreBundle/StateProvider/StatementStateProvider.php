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
use demosplan\DemosPlanCoreBundle\Api\Statement\AccessChecker;
use demosplan\DemosPlanCoreBundle\ApiResources\StatementResource;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementService;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Webmozart\Assert\Assert;

class StatementStateProvider implements ProviderInterface
{
    public function __construct(
        private readonly AccessChecker $accessChecker,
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
        // Checked before loading, as loading may have side effects (e.g. reports the statement as viewed).
        // A statement the user may not access is reported as not found.
        if (!$this->accessChecker->canAccessStatement($id)) {
            return null;
        }

        $statement = $this->statementService->getStatement($id);
        if (null === $statement) {
            return null;
        }

        return StatementResource::fromEntity($statement, $this->statementService->getProcessingStatus($statement));
    }
}
