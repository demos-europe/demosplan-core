<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\Statement\Extension;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use demosplan\DemosPlanCoreBundle\Api\Statement\AccessChecker;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Repository\StatementRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\Request;

/**
 * Restricts Statement collection queries to the statements the current user may access.
 *
 * Access rules come from EDT conditions ({@see AccessChecker::getAccessConditions()}), but those
 * cannot be applied directly to API Platform's shared QueryBuilder. So we build a second
 * QueryBuilder via {@see StatementRepository::generateAccessConditionQueryBuilder()}, select the
 * statement IDs, and apply it as a subquery: `<rootAlias>.id IN (<subquery DQL>)`.
 *
 * Note: `$resourceClass` is the Doctrine entity class (`Statement::class`), not the API resource
 * class.
 */
final class StatementDoctrineAccessExtension implements QueryCollectionExtensionInterface
{
    public function __construct(
        private readonly AccessChecker $accessChecker,
        private readonly StatementRepository $statementRepository,
    ) {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (Statement::class !== $resourceClass) {
            return;
        }

        $subQueryBuilder = $this->statementRepository->generateAccessConditionQueryBuilder(
            $this->accessChecker->getAccessConditions(includePlaceholders: $this->isPlaceholderInclusionRequested($context))
        );
        $subAlias = $subQueryBuilder->getRootAliases()[0];
        $subQueryBuilder->select("$subAlias.id");

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere($queryBuilder->expr()->in("$rootAlias.id", $subQueryBuilder->getDQL()));

        foreach ($subQueryBuilder->getParameters() as $parameter) {
            $queryBuilder->setParameter($parameter->getName(), $parameter->getValue(), $parameter->getType());
        }
    }

    /**
     * Only the read-only Stellungnahmeliste is allowed to see the placeholders left behind by moved
     * statements; it opts in with the query parameter `includePlaceholders` (as in the 2.0 resource).
     */
    private function isPlaceholderInclusionRequested(array $context): bool
    {
        $request = $context['request'] ?? null;

        return $request instanceof Request && $request->query->getBoolean('includePlaceholders');
    }
}
