<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Map;

use demosplan\DemosPlanCoreBundle\Entity\Map\GisLayer;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<GisLayer>
 */
final class GisLayerFactory extends PersistentObjectFactory
{
    protected function defaults(): array
    {
        return [
            'name'    => self::faker()->words(3, true),
            'url'     => self::faker()->url(),
            'type'    => 'overlay',
            'layers'  => '0',
            'order'   => self::faker()->numberBetween(0, 100),
            'opacity' => 100,
            'enabled' => true,
        ];
    }

    protected function initialize(): static
    {
        return $this;
    }

    public static function class(): string
    {
        return GisLayer::class;
    }
}
