<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\Claim;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use demosplan\DemosPlanCoreBundle\ApiResources\ApiPlatformConstants;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use Webmozart\Assert\Assert;

/**
 * The user a statement is assigned to (claimed by). Only reachable as a relationship of a
 * statement, there is deliberately no public endpoint, same as for the legacy 2.0 `Claim`
 * resource type.
 */
#[ApiResource(
    shortName: 'Claim',
    operations: [
        new NotExposed(uriTemplate: '/Claim/{id}'),
    ],
    formats: ['jsonapi'],
    routePrefix: ApiPlatformConstants::ROUTE_PREFIX_V3,
)]
#[ApiFilter(PropertyFilter::class)]
class ClaimResource
{
    #[ApiProperty(readable: false, identifier: true)]
    public string $id = '';

    #[ApiProperty(readable: true, writable: false)]
    public string $name = '';

    #[ApiProperty(readable: true, writable: false)]
    public string $orgaName = '';

    public static function fromEntity(UserInterface $user): self
    {
        Assert::isInstanceOf($user, User::class);

        $resource = new self();
        $resource->id = $user->getId();
        $resource->name = $user->getName();
        $resource->orgaName = (string) $user->getOrgaName();

        return $resource;
    }
}
