<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\SourceStatementAttachment;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use DemosEurope\DemosplanAddon\Contracts\Entities\StatementAttachmentInterface;
use demosplan\DemosPlanCoreBundle\Api\File\FileResource;
use demosplan\DemosPlanCoreBundle\ApiResources\ApiPlatformConstants;

/**
 * The original file (e.g. a PDF) a statement was created from.
 *
 * Only reachable as a relationship of a statement. There is deliberately no public endpoint,
 * same as for the legacy 2.0 resource type.
 */
#[ApiResource(
    shortName: 'SourceStatementAttachment',
    operations: [
        new NotExposed(uriTemplate: '/SourceStatementAttachment/{id}'),
    ],
    formats: ['jsonapi'],
    routePrefix: ApiPlatformConstants::ROUTE_PREFIX_V3,
)]
#[ApiFilter(PropertyFilter::class)]
class SourceStatementAttachmentResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public string $id = '';

    #[ApiProperty(readable: true, writable: false)]
    public ?FileResource $file = null;

    /**
     * Always {@link StatementAttachmentInterface::SOURCE_STATEMENT}, kept for parity with the 2.0 resource type.
     */
    #[ApiProperty(readable: true, writable: false)]
    public string $attachmentType = StatementAttachmentInterface::SOURCE_STATEMENT;

    /**
     * @param bool $withFile whether to expose the file (requires additional permissions)
     */
    public static function fromEntity(StatementAttachmentInterface $attachment, bool $withFile = true): self
    {
        $resource = new self();
        $resource->id = $attachment->getId() ?? '';
        $resource->file = $withFile ? FileResource::fromEntity($attachment->getFile()) : null;

        return $resource;
    }
}
