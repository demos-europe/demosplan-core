<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\Statement\Filter;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use demosplan\DemosPlanCoreBundle\Api\Statement\AccessChecker;
use demosplan\DemosPlanCoreBundle\Logic\ApiRequest\JsonApiEsService;
use demosplan\DemosPlanCoreBundle\Logic\ApiRequest\SearchParams;
use demosplan\DemosPlanCoreBundle\Repository\StatementRepository;
use demosplan\DemosPlanCoreBundle\ResourceTypes\StatementResourceType;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\Request;

/**
 * The search box of the statement list: `search[value]=<term>` and, to search in some fields only,
 * `search[fieldsToSearch][]=<field>`.
 *
 * The statements are searched in Elasticsearch, like the 2.0 resource does, and not with a SQL LIKE over
 * many columns (see {@see \demosplan\DemosPlanCoreBundle\Api\StatementSegment\Extension\SegmentTextSearchExtension}
 * for the measured difference). Elasticsearch returns the ids of the matching statements among the
 * accessible ones; this filter restricts the query to them.
 *
 * {@see StatementResourceType} is only used as the source of the search configuration (index, scopes and
 * the searchable fields), so the field names are the ones of the 2.0 resource.
 */
final class StatementTextSearchFilter implements FilterInterface
{
    public function __construct(
        private readonly AccessChecker $accessChecker,
        private readonly JsonApiEsService $jsonApiEsService,
        private readonly StatementRepository $statementRepository,
        private readonly StatementResourceType $statementResourceType,
    ) {
    }

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $search = $context['parameter']?->getValue();
        if (!is_array($search)) {
            return;
        }

        $searchParams = SearchParams::createOptional(array_filter([
            'value'          => $search['value'] ?? null,
            'fieldsToSearch' => $search['fieldsToSearch'] ?? null,
        ], static fn (mixed $value): bool => null !== $value));
        // Without a search term there is nothing to search for.
        if (!$searchParams instanceof SearchParams) {
            return;
        }

        $matchedIds = $this->findMatchingIds($searchParams, $context);
        $rootAlias = $queryBuilder->getRootAliases()[0];
        if ([] === $matchedIds) {
            $queryBuilder->andWhere('1 = 0');

            return;
        }

        $queryBuilder
            ->andWhere($queryBuilder->expr()->in("$rootAlias.id", ':searchMatchedIds'))
            ->setParameter('searchMatchedIds', $matchedIds);
    }

    /**
     * @return list<string>
     */
    private function findMatchingIds(SearchParams $searchParams, array $context): array
    {
        // The accessible statements are the universe that is searched, so access and search are
        // handled in a single Elasticsearch query.
        $accessibleIds = $this->getAccessibleIds($context);
        if ([] === $accessibleIds) {
            return [];
        }

        $elasticsearchResult = $this->jsonApiEsService->getEsFilteredResult(
            $this->statementResourceType,
            $accessibleIds,
            $searchParams,
            true,
            null
        );

        return array_column($this->jsonApiEsService->toLegacyResultES($elasticsearchResult), 'id');
    }

    /**
     * @return list<string>
     */
    private function getAccessibleIds(array $context): array
    {
        // Placeholders are only part of the list if requested, see StatementDoctrineAccessExtension.
        $request = $context['request'] ?? null;
        $includePlaceholders = $request instanceof Request && $request->query->getBoolean('includePlaceholders');

        $queryBuilder = $this->statementRepository->generateAccessConditionQueryBuilder(
            $this->accessChecker->getAccessConditions(includePlaceholders: $includePlaceholders)
        );
        $alias = $queryBuilder->getRootAliases()[0];

        return $queryBuilder->select("$alias.id")->getQuery()->getSingleColumnResult();
    }

    public function getDescription(string $resourceClass): array
    {
        return [
            'search[value]' => [
                'type'        => 'string',
                'required'    => false,
                'description' => 'Text to search for in the statements.',
            ],
            'search[fieldsToSearch][]' => [
                'type'          => 'string',
                'required'      => false,
                'is_collection' => true,
                'description'   => 'Names of the fields to search in; all fields if omitted.',
            ],
        ];
    }
}
