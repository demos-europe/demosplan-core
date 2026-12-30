<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\Common;

use Doctrine\ORM\QueryBuilder;

/**
 * Shared by the Doctrine access extensions, which restrict API Platform's collection queries to
 * the entities matching a second query built from EDT access conditions.
 */
trait AccessSubqueryTrait
{
    /**
     * Adds `<rootAlias>.id IN (<subquery>)` to the query and merges the parameters of the subquery into it.
     */
    private function restrictToSubquery(QueryBuilder $queryBuilder, QueryBuilder $subQueryBuilder): void
    {
        $subAlias = $subQueryBuilder->getRootAliases()[0];
        $subQueryBuilder->select("$subAlias.id");

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $queryBuilder->andWhere($queryBuilder->expr()->in("$rootAlias.id", $subQueryBuilder->getDQL()));

        foreach ($subQueryBuilder->getParameters() as $parameter) {
            $queryBuilder->setParameter($parameter->getName(), $parameter->getValue(), $parameter->getType());
        }
    }
}
