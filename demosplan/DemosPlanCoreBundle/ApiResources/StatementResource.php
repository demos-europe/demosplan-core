<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\ApiResources;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementAttachmentInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementInterface;
use demosplan\DemosPlanCoreBundle\Api\Claim\ClaimResource;
use demosplan\DemosPlanCoreBundle\Api\Common\Filter\SubmitterTypeFilter;
use demosplan\DemosPlanCoreBundle\Api\SourceStatementAttachment\SourceStatementAttachmentResource;
use demosplan\DemosPlanCoreBundle\Api\Statement\Filter\StatementTextSearchFilter;
use demosplan\DemosPlanCoreBundle\Api\StatementSegment\Filter\CustomFieldFilter;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\StateProvider\StatementStateProvider;
use demosplan\DemosPlanCoreBundle\Utils\CustomField\Constraint\CustomFieldOptionSelection;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    shortName: 'Statement',
    operations: [
        new GetCollection(
            uriTemplate: '/Statement',
            paginationEnabled: true,
            paginationMaximumItemsPerPage: 100,
            paginationClientEnabled: true,
            paginationClientItemsPerPage: true,
            // The paths are those of the Doctrine entity, which is only known to API Platform at runtime
            // (see StatementStateProvider), so each parameter names it with `filterClass`.
            // The parameters are applied in the order they are listed here, which matters for the three
            // plan document keys: they are meant to be sorted by together, in this order.
            parameters: [
                // The access rules can allow more than the current procedure (allowedSegmentAccessProcedures).
                'filter[procedureId]'             => new QueryParameter(filter: new ExactFilter(), property: 'procedure.id', filterClass: Statement::class),
                // search[value]=<term>&search[fieldsToSearch][]=<field>: searched in Elasticsearch, see the filter.
                'search'                          => new QueryParameter(
                    filter: StatementTextSearchFilter::class,
                    filterClass: Statement::class,
                    constraints: [
                        new Assert\Sequentially([
                            new Assert\Type('array'),
                            new Assert\Collection(
                                fields: [
                                    'value'          => new Assert\Type('string'),
                                    'fieldsToSearch' => new Assert\Optional([new Assert\Type('array'), new Assert\All([new Assert\Type('string')])]),
                                ],
                                allowMissingFields: true,
                            ),
                        ]),
                    ],
                ),
                // customField[<fieldId>][]=<optionId>: any selected option of a field, every selected field.
                'customField'                     => new QueryParameter(
                    filter: CustomFieldFilter::class,
                    filterContext: ['permission' => 'field_statements_custom_fields'],
                    filterClass: Statement::class,
                    constraints: [
                        // Sequentially: the options are only looked up once the shape is known to be valid.
                        new Assert\Sequentially([
                            new Assert\Type('array'),
                            new Assert\All([
                                new Assert\Type('array'),
                                new Assert\All([new Assert\Type('string'), new Assert\NotBlank(), new Assert\Uuid(strict: false)]),
                            ]),
                            new CustomFieldOptionSelection(),
                        ]),
                    ],
                ),
                'order[submitDate]'               => new QueryParameter(filter: new SortFilter(), property: 'submit', filterClass: Statement::class),
                'order[submitName]'               => new QueryParameter(filter: new SortFilter(), property: 'meta.submitName', filterClass: Statement::class),
                'order[internId]'                 => new QueryParameter(filter: new SortFilter(), property: 'original.internId', filterClass: Statement::class),
                'order[initialOrganisationName]'  => new QueryParameter(filter: new SortFilter(), property: 'meta.orgaName', filterClass: Statement::class),
                'order[elementTitle]'             => new QueryParameter(filter: new SortFilter(), property: 'element.title', filterClass: Statement::class),
                'order[documentTitle]'            => new QueryParameter(filter: new SortFilter(), property: 'document.title', filterClass: Statement::class),
                'order[paragraphTitle]'           => new QueryParameter(filter: new SortFilter(), property: 'paragraph.title', filterClass: Statement::class),
                // submitterType[]=citizen|institution: who submitted the statement; both selected matches all.
                'submitterType'                   => new QueryParameter(
                    filter: SubmitterTypeFilter::class,
                    property: 'organisation',
                    description: 'Submitter type of the statement: "citizen" or "institution". Selecting both matches all.',
                    schema: ['type' => 'array', 'items' => ['type' => 'string', 'enum' => SubmitterTypeFilter::TYPES]],
                    castToArray: true,
                    constraints: [new Assert\All([new Assert\Choice(choices: SubmitterTypeFilter::TYPES)])],
                    filterClass: Statement::class,
                ),
            ],
        ),
        new Get(uriTemplate: '/Statement/{id}'),
    ],
    formats: ['jsonapi'],
    routePrefix: '/3.0',
    provider: StatementStateProvider::class,
)]
#[ApiFilter(PropertyFilter::class)]
class StatementResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public string $id = '';

    #[ApiProperty(readable: true, writable: false)]
    public ?string $externId = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $internId = null;

    #[ApiProperty(readable: true, writable: false)]
    public bool $isSubmittedByCitizen = false;

    #[ApiProperty(readable: true, writable: false)]
    public string $authorName = '';

    #[ApiProperty(readable: true, writable: false)]
    public string $initialOrganisationName = '';

    #[ApiProperty(readable: true, writable: false)]
    public ?string $initialOrganisationDepartmentName = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $initialOrganisationStreet = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $initialOrganisationHouseNumber = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $initialOrganisationPostalCode = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $initialOrganisationCity = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $authoredDate = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $submitDate = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $submitName = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $submitType = null;

    /**
     * Null if the user may not read the memo, see {@link fromEntity()}.
     */
    #[ApiProperty(readable: true, writable: false)]
    public ?string $memo = null;

    /**
     * The custom field values of the statement. Set by the provider, only for users who may see them.
     */
    #[ApiProperty(readable: true, writable: false)]
    public ?array $customFields = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $status = null;

    /**
     * Set by the provider, which counts the segments of all statements of a page at once.
     */
    #[ApiProperty(readable: true, writable: false)]
    public int $segmentsCount = 0;

    /**
     * Set by the provider. Only statements of a source procedure that is coupled to another
     * procedure can be synchronized.
     */
    #[ApiProperty(readable: true, writable: false)]
    public bool $synchronized = false;

    #[ApiProperty(readable: true, writable: false)]
    public bool $isCluster = false;

    #[ApiProperty(readable: true, writable: false)]
    public bool $isPlaceholder = false;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $movedStatementId = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $movedToProcedureId = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $movedToProcedureName = null;

    #[ApiProperty(readable: true, writable: false)]
    public string $name = '';

    /**
     * The shortened, purified text. Set by the provider, because purifying needs a service.
     */
    #[ApiProperty(readable: true, writable: false)]
    public string $text = '';

    #[ApiProperty(readable: true, writable: false)]
    public bool $textIsTruncated = false;

    /**
     * Only filled with the assessment permission, see {@link fromEntity()}.
     */
    #[ApiProperty(readable: true, writable: false)]
    public ?string $originalId = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $documentTitle = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $elementTitle = null;

    #[ApiProperty(readable: true, writable: false)]
    public ?string $paragraphTitle = null;

    /**
     * The original files the statement was created from (e.g. a PDF). Empty unless requested via
     * {@link fromEntity()}.
     *
     * @var list<SourceStatementAttachmentResource>
     */
    #[ApiProperty(readable: true, writable: false)]
    public array $sourceAttachment = [];

    /**
     * The user the statement is claimed by. Null unless requested via {@link fromEntity()}.
     */
    #[ApiProperty(readable: true, writable: false)]
    public ?ClaimResource $assignee = null;

    /**
     * @param bool $withMemo              whether to fill {@link $memo}; defaults to true, because the memo of the parent statement of a segment is not permission-gated
     * @param bool $withAssessmentFields  whether to fill the fields only users with the assessment permission may see:
     *                                    {@link $assignee}, {@link $originalId} and the document, element and paragraph titles
     * @param bool $withSourceAttachments whether to fill {@link $sourceAttachment}
     * @param bool $withSourceFile        whether the attachments should contain their file (only used with $withSourceAttachments)
     */
    public static function fromEntity(
        StatementInterface $statement,
        ?string $status = null,
        bool $withSourceAttachments = false,
        bool $withSourceFile = false,
        bool $withAssessmentFields = false,
        bool $withMemo = true,
    ): self {
        $resource = new self();
        $resource->id = $statement->getId();
        $resource->externId = $statement->getExternId();
        $resource->internId = $statement->getInternId();
        $resource->isSubmittedByCitizen = $statement->isSubmittedByCitizen();
        $resource->authorName = $statement->getAuthorName();
        $resource->initialOrganisationName = $statement->getMeta()->getOrgaName();
        $resource->initialOrganisationDepartmentName = $statement->getMeta()->getOrgaDepartmentName();
        $resource->initialOrganisationStreet = $statement->getMeta()->getOrgaStreet();
        $resource->initialOrganisationHouseNumber = $statement->getMeta()->getHouseNumber();
        $resource->initialOrganisationPostalCode = $statement->getMeta()->getOrgaPostalCode();
        $resource->initialOrganisationCity = $statement->getMeta()->getOrgaCity();
        $resource->authoredDate = $statement->getMeta()->getAuthoredDateObject()?->format(DATE_ATOM);
        $resource->submitDate = $statement->getSubmitObject()?->format(DATE_ATOM);
        $resource->submitName = $statement->getMeta()->getSubmitName();
        $resource->submitType = $statement->getSubmitType();
        $resource->memo = $withMemo ? $statement->getMemo() : null;
        $resource->status = $status;
        $resource->isCluster = $statement->isClusterStatement();
        $resource->isPlaceholder = $statement->isPlaceholder();
        $resource->movedStatementId = $statement->getMovedStatementId();
        $resource->movedToProcedureId = $statement->getMovedToProcedureId();
        $resource->movedToProcedureName = $statement->getMovedToProcedureName();
        $resource->name = $statement->getName();
        $resource->textIsTruncated = $statement->getText() !== $statement->getTextShort();
        if ($withSourceAttachments) {
            $resource->sourceAttachment = self::mapSourceAttachments($statement, $withSourceFile);
        }

        if ($withAssessmentFields) {
            $assignee = $statement->getAssignee();
            $resource->assignee = null === $assignee ? null : ClaimResource::fromEntity($assignee);
            $resource->originalId = $statement->getOriginalId();
            $resource->documentTitle = $statement->getDocumentTitle();
            $resource->elementTitle = $statement->getElement()?->getTitle();
            $resource->paragraphTitle = $statement->getParagraph()?->getTitle();
        }

        return $resource;
    }

    /**
     * @return list<SourceStatementAttachmentResource>
     */
    private static function mapSourceAttachments(StatementInterface $statement, bool $withFile): array
    {
        $sourceAttachments = $statement->getAttachments()->filter(
            static fn (StatementAttachmentInterface $attachment): bool => StatementAttachmentInterface::SOURCE_STATEMENT === $attachment->getType()
        );

        return array_values($sourceAttachments->map(
            static fn (StatementAttachmentInterface $attachment): SourceStatementAttachmentResource => SourceStatementAttachmentResource::fromEntity($attachment, $withFile)
        )->toArray());
    }
}
