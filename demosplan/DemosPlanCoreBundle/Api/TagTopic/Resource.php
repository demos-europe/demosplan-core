<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Api\TagTopic;

use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Serializer\Filter\PropertyFilter;
use DemosEurope\DemosplanAddon\Contracts\Entities\TagTopicInterface;
use demosplan\DemosPlanCoreBundle\ApiResources\ApiPlatformConstants;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Tag;
use demosplan\DemosPlanCoreBundle\Api\Tag\Resource as TagResource;

#[ApiResource(
    shortName: 'TagTopic',
    operations: [
        new GetCollection(uriTemplate: '/TagTopic', paginationEnabled: false),
        new Get(uriTemplate: '/TagTopic/{id}'),
    ],
    formats: ['jsonapi'],
    routePrefix: ApiPlatformConstants::ROUTE_PREFIX_V3,
    provider: Provider::class,
)]
#[ApiFilter(PropertyFilter::class)]
#[ApiFilter(OrderFilter::class, properties: ['id', 'title'])]
class Resource
{
    #[ApiProperty(readable: false, identifier: true)]
    public string $id = '';

    #[ApiProperty(readable: true, writable: false)]
    public string $title = '';

    /** @var list<TagResource> */
    #[ApiProperty(readable: true, writable: false)]
    public array $tags = [];

    public static function fromEntity(TagTopicInterface $topic, bool $withTags = false): self
    {
        $resource = new self();
        $resource->id = $topic->getId();
        $resource->title = $topic->getTitle();

        if ($withTags) {
            $resource->tags = array_map(
                static fn (Tag $tag): TagResource => TagResource::fromEntity($tag),
                $topic->getTags()->getValues() // already ordered by sortIndex via #[ORM\OrderBy]
            );
        }

        return $resource;
    }
}
