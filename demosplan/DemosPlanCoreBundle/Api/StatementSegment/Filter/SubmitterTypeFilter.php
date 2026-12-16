<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\StatementSegment\Filter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;
use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Doctrine\ORM\QueryBuilder;

/**
 * Narrows by who submitted the statement: `submitterType[]=citizen|institution`.
 *
 * The parameter's `property` is the Doctrine path to the organisation of the submitting statement, so the
 * filter is not tied to segments. A citizen is a submitter of the default citizen organisation; everyone
 * else, including a statement without any organisation, is an institution. Selecting both types
 * (or none) does not narrow anything.
 *
 * This is the query form of {@see Statement::isSubmittedByCitizen()} and
 * {@see Statement::isSubmittedByOrganisation()}. Keep them equivalent;
 * StatementSegmentSubmitterTypeFilterApiTest checks it.
 */
final class SubmitterTypeFilter implements FilterInterface
{
    public const CITIZEN = 'citizen';
    public const INSTITUTION = 'institution';
    public const TYPES = [self::CITIZEN, self::INSTITUTION];

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'];
        $selectedType = $this->getSingleSelectedType($parameter->getValue());
        if (null === $selectedType) {
            return;
        }

        $organisation = $this->joinToOrganisation($parameter, $queryBuilder, $queryNameGenerator);
        $citizenOrgaParameter = $queryNameGenerator->generateParameterName('citizenOrgaId');
        $queryBuilder->setParameter($citizenOrgaParameter, UserInterface::ANONYMOUS_USER_ORGA_ID);

        $expr = $queryBuilder->expr();
        $queryBuilder->andWhere(
            self::CITIZEN === $selectedType
                ? $expr->eq($organisation, ":$citizenOrgaParameter")
                : $expr->orX($expr->isNull($organisation), $expr->neq($organisation, ":$citizenOrgaParameter"))
        );
    }

    /**
     * Required by the interface; the parameter's `description` and `schema` document the filter in OpenAPI.
     */
    public function getDescription(string $resourceClass): array
    {
        return [];
    }

    /**
     * Joins the associations on the way to the organisation and returns the organisation's field path.
     *
     * The parameter's `property` is a Doctrine path (e.g. `parentStatementOfSegment.organisation`); it is
     * not resolved by API Platform, because the resource names the association differently.
     */
    private function joinToOrganisation(Parameter $parameter, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator): string
    {
        $path = $parameter->getExtraProperties()['query_property'] ?? $parameter->getProperty();
        $segments = explode('.', (string) $path);
        $organisationField = array_pop($segments);

        $alias = $queryBuilder->getRootAliases()[0];
        foreach ($segments as $association) {
            $joinAlias = $queryNameGenerator->generateJoinAlias($association);
            $queryBuilder->leftJoin("$alias.$association", $joinAlias);
            $alias = $joinAlias;
        }

        return "$alias.$organisationField";
    }

    /**
     * The only selected type, or null if the selection does not narrow anything.
     */
    private function getSingleSelectedType(mixed $value): ?string
    {
        if (!is_array($value)) {
            return null;
        }

        $selectedTypes = array_intersect(self::TYPES, $value);

        return 1 === count($selectedTypes) ? reset($selectedTypes) : null;
    }
}
