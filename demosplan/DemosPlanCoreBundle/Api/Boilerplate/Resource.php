<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\Boilerplate;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use demosplan\DemosPlanCoreBundle\ApiResources\ApiPlatformConstants;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Boilerplate;

/**
 * The boilerplate assigned to a tag. Only reachable as a relationship of a tag, there is
 * deliberately no public endpoint. Boilerplates themselves are still served by the 2.0 API.
 */
#[ApiResource(
    shortName: 'Boilerplate',
    operations: [
        new NotExposed(uriTemplate: '/Boilerplate/{id}'),
    ],
    formats: ['jsonapi'],
    routePrefix: ApiPlatformConstants::ROUTE_PREFIX_V3,
)]
#[ApiFilter(PropertyFilter::class)]
class Resource
{
    #[ApiProperty(readable: false, identifier: true)]
    public string $id = '';

    #[ApiProperty(readable: true, writable: false)]
    public string $title = '';

    public static function fromEntity(Boilerplate $boilerplate): self
    {
        $resource = new self();
        $resource->id = $boilerplate->getId();
        $resource->title = $boilerplate->getTitle();

        return $resource;
    }
}
