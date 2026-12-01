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

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementAttachmentInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementInterface;
use demosplan\DemosPlanCoreBundle\Api\Claim\ClaimResource;
use demosplan\DemosPlanCoreBundle\Api\SourceStatementAttachment\SourceStatementAttachmentResource;
use demosplan\DemosPlanCoreBundle\StateProvider\StatementStateProvider;

#[ApiResource(
    shortName: 'Statement',
    operations: [
        new GetCollection(
            uriTemplate: '/Statement',
            paginationEnabled: true,
            paginationMaximumItemsPerPage: 100,
            paginationClientEnabled: true,
            paginationClientItemsPerPage: true,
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

    #[ApiProperty(readable: true, writable: false)]
    public string $memo = '';

    #[ApiProperty(readable: true, writable: false)]
    public ?string $status = null;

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
     * @param bool $withAssignee          whether to fill {@link $assignee}
     * @param bool $withSourceAttachments whether to fill {@link $sourceAttachment}
     * @param bool $withSourceFile        whether the attachments should contain their file (only used with $withSourceAttachments)
     */
    public static function fromEntity(
        StatementInterface $statement,
        ?string $status = null,
        bool $withSourceAttachments = false,
        bool $withSourceFile = false,
        bool $withAssignee = false,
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
        $resource->memo = $statement->getMemo();
        $resource->status = $status;
        if ($withSourceAttachments) {
            $resource->sourceAttachment = self::mapSourceAttachments($statement, $withSourceFile);
        }

        $assignee = $statement->getAssignee();
        if ($withAssignee && null !== $assignee) {
            $resource->assignee = ClaimResource::fromEntity($assignee);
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
