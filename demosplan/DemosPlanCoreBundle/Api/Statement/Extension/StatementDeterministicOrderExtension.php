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
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Doctrine\ORM\QueryBuilder;

/**
 * Appends the statement id as a final, always-unique sort key.
 *
 * Without it, rows that are equal in the requested ordering (or all rows, if none is requested) may
 * be returned in a different order by the database for each page query, so a statement can be
 * shown twice or not at all when paging. `addOrderBy()` appends to the client-requested ordering
 * instead of replacing it.
 */
final class StatementDeterministicOrderExtension implements QueryCollectionExtensionInterface
{
    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        if (Statement::class !== $resourceClass) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->addOrderBy("$rootAlias.id", 'ASC');
    }
}
