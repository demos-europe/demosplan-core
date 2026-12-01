<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\File;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use DemosEurope\DemosplanAddon\Contracts\Entities\FileInterface;
use demosplan\DemosPlanCoreBundle\ApiResources\ApiPlatformConstants;
use demosplan\DemosPlanCoreBundle\Entity\File;
use Webmozart\Assert\Assert;

/**
 * Only reachable as a relationship of other resources (e.g. the file of a source statement attachment).
 * There is deliberately no public endpoint, same as for the legacy 2.0 resource type with the
 * statement list permissions.
 */
#[ApiResource(
    shortName: 'File',
    operations: [
        new NotExposed(uriTemplate: '/File/{id}'),
    ],
    formats: ['jsonapi'],
    routePrefix: ApiPlatformConstants::ROUTE_PREFIX_V3,
)]
#[ApiFilter(PropertyFilter::class)]
class FileResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public string $id = '';

    #[ApiProperty(readable: true, writable: false)]
    public string $hash = '';

    public static function fromEntity(FileInterface $file): self
    {
        Assert::isInstanceOf($file, File::class);

        $resource = new self();
        // The `id` property of the File entity is not filled, the actual identifier is `ident`.
        $resource->id = $file->getIdent() ?? '';
        $resource->hash = (string) $file->getHash();

        return $resource;
    }
}
