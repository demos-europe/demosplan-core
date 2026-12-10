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
use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Narrows segments by who submitted their statement: `submitterType[]=citizen|institution`.
 *
 * A citizen is a submitter belonging to the default citizen organisation; everyone else, including
 * a statement without any organisation, is an institution. Selecting both types (or none) does not
 * narrow anything.
 */
final class SubmitterTypeFilter implements FilterInterface
{
    public const CITIZEN = 'citizen';
    public const INSTITUTION = 'institution';
    public const TYPES = [self::CITIZEN, self::INSTITUTION];

    private const PARENT_STATEMENT_ASSOCIATION = 'parentStatementOfSegment';

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $parameter = $context['parameter'] ?? null;
        $value = $parameter?->getValue();

        if (!is_array($value)) {
            return;
        }

        $wantsCitizen = in_array(self::CITIZEN, $value, true);
        $wantsInstitution = in_array(self::INSTITUTION, $value, true);

        // Neither or both types selected: every segment matches.
        if ($wantsCitizen === $wantsInstitution) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];
        $statementAlias = $queryNameGenerator->generateJoinAlias('submitterTypeStatement');
        $citizenOrgaParameter = $queryNameGenerator->generateParameterName('citizenOrgaId');

        $queryBuilder->leftJoin("$rootAlias.".self::PARENT_STATEMENT_ASSOCIATION, $statementAlias);
        $queryBuilder->setParameter($citizenOrgaParameter, UserInterface::ANONYMOUS_USER_ORGA_ID);

        if ($wantsCitizen) {
            $queryBuilder->andWhere("$statementAlias.organisation = :$citizenOrgaParameter");

            return;
        }

        $queryBuilder->andWhere($queryBuilder->expr()->orX(
            $queryBuilder->expr()->isNull("$statementAlias.organisation"),
            "$statementAlias.organisation != :$citizenOrgaParameter",
        ));
    }

    public function getDescription(string $resourceClass): array
    {
        return [
            'submitterType' => [
                'property'      => self::PARENT_STATEMENT_ASSOCIATION.'.organisation',
                'type'          => 'string',
                'required'      => false,
                'is_collection' => true,
                'description'   => 'Filter by the submitter type of the segment\'s statement: "citizen" or "institution".',
                'schema'        => [
                    'type'  => 'array',
                    'items' => ['type' => 'string', 'enum' => self::TYPES],
                ],
            ],
        ];
    }
}
