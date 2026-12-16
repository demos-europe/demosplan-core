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

use ApiPlatform\Doctrine\Orm\State\CollectionProvider as DoctrineCollectionProvider;
use ApiPlatform\Doctrine\Orm\State\Options as DoctrineOptions;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\PaginatorInterface;
use ApiPlatform\State\ProviderInterface;
use Closure;
use DemosEurope\DemosplanAddon\Contracts\CurrentUserInterface;
use demosplan\DemosPlanCoreBundle\Api\Common\MappingPaginator;
use demosplan\DemosPlanCoreBundle\Api\Statement\AccessChecker;
use demosplan\DemosPlanCoreBundle\Api\Statement\StatementEnrichment;
use demosplan\DemosPlanCoreBundle\ApiResources\StatementResource;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Repository\StatementRepository;
use demosplan\DemosPlanCoreBundle\Services\HTMLSanitizer;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Webmozart\Assert\Assert;

class StatementStateProvider implements ProviderInterface
{
    /**
     * The relations the statement list reads. API Platform joins and selects them together with the
     * statements (its eager loading) instead of loading them one statement at a time. Its eager loading
     * works from the serializer context key `attributes`, which holds the names of the relations of the
     * Doctrine entity; there is no way yet to derive them from the resource class, see
     * https://github.com/api-platform/core/issues/8765. Remove this once API Platform supports it.
     *
     * The original statement is not listed on purpose: loaded lazily it costs one query per statement,
     * joined it costs two (its own meta data and GDPR consent are loaded one by one).
     */
    private const EAGER_LOADED_RELATIONS = [
        'assignee'     => [],
        'document'     => [],
        'element'      => [],
        'gdprConsent'  => [],
        'meta'         => [],
        'organisation' => [],
        'paragraph'    => [],
    ];

    public function __construct(
        private readonly AccessChecker $accessChecker,
        private readonly CurrentUserInterface $currentUser,
        private readonly DoctrineCollectionProvider $doctrineCollectionProvider,
        private readonly HTMLSanitizer $htmlSanitizer,
        private readonly StatementEnrichment $enrichment,
        private readonly StatementRepository $statementRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        Assert::same($operation->getClass(), StatementResource::class);

        if (!$this->accessChecker->isAvailable()) {
            throw new AccessDeniedHttpException('Access denied: insufficient permissions to access statements');
        }

        if ($operation instanceof CollectionOperationInterface) {
            return $this->provideCollection($operation, $uriVariables, $context);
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

        return ($this->createMapper([$statement]))($statement);
    }

    /**
     * Lets API Platform's Doctrine provider load the statements, so access control
     * ({@see Extension\StatementDoctrineAccessExtension}) and the order are applied automatically.
     * Results are paginated via `page`/`itemsPerPage` (max 100 per page); `pagination=false` returns everything.
     *
     * @return PaginatorInterface<StatementResource>|list<StatementResource>
     */
    private function provideCollection(Operation $operation, array $uriVariables, array $context): PaginatorInterface|array
    {
        // handleLinks has to be set or API Platform throws an error, but we don't need it to do anything here.
        $operation = $operation->withStateOptions(new DoctrineOptions(
            entityClass: Statement::class,
            handleLinks: static function (): void {
                // Intentionally empty: API Platform requires handleLinks to be set,
                // but no link handling is needed here.
            }
        ));

        $context[AbstractNormalizer::ATTRIBUTES] = self::EAGER_LOADED_RELATIONS;

        $result = $this->doctrineCollectionProvider->provide($operation, $uriVariables, $context);

        // Materialized here (rather than left lazy) so the calculated fields can be loaded for all
        // statements at once. For a paginator this costs no extra query: its iterator is cached, so
        // the MappingPaginator below reuses the already fetched result.
        $statements = $result instanceof PaginatorInterface || !is_array($result)
            ? iterator_to_array($result)
            : $result;

        $map = $this->createMapper(array_values($statements));

        if ($result instanceof PaginatorInterface) {
            return new MappingPaginator($result, $map);
        }

        return array_map($map, $statements);
    }

    /**
     * Loads everything the mapping needs once (the calculated fields for all given statements and the
     * permissions) and returns the function that maps a single statement.
     *
     * @param list<Statement> $statements
     *
     * @return Closure(Statement): StatementResource
     */
    private function createMapper(array $statements): Closure
    {
        $extras = $this->enrichment->forStatements($statements);
        $withSourceAttachments = $this->currentUser->hasPermission('feature_read_source_statement_via_api');
        $withSourceFile = $this->canReadFiles();
        $withAssessmentFields = $this->accessChecker->hasAssessmentPermission();
        $withMemo = $this->currentUser->hasPermission('field_statement_memo');
        // As in the 2.0 resource, the custom fields are part of the assessment data.
        $withCustomFields = $withAssessmentFields && $this->currentUser->hasPermission('field_statements_custom_fields');

        return function (Statement $statement) use ($extras, $withSourceAttachments, $withSourceFile, $withAssessmentFields, $withMemo, $withCustomFields): StatementResource {
            $resource = StatementResource::fromEntity(
                $statement,
                $extras[$statement->getId()]->status,
                $withSourceAttachments,
                $withSourceFile,
                $withAssessmentFields,
                $withMemo
            );
            if ($withCustomFields) {
                $resource->customFields = $statement->getCustomFields()?->toJson();
            }
            $resource->segmentsCount = $extras[$statement->getId()]->segmentsCount;
            $resource->synchronized = $extras[$statement->getId()]->synchronized;
            $resource->text = $this->htmlSanitizer->purify($statement->getTextShort());

            return $resource;
        };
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
