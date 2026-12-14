<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement;

use demosplan\DemosPlanCoreBundle\Entity\Statement\RecommendationVersion;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<RecommendationVersion>
 */
final class RecommendationVersionFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return RecommendationVersion::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'statement'          => SegmentFactory::new(),
            'versionNumber'      => 1,
            'recommendationText' => self::faker()->text(500),
        ];
    }
}
