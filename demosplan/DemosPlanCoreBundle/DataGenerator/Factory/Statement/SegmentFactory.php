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

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Workflow\PlaceFactory;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Segment;
use demosplan\DemosPlanCoreBundle\Repository\SegmentRepository;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Segment>
 *
 * @method        Segment                                                   create(array|callable $attributes = [])
 * @method static Segment                                                   createOne(array $attributes = [])
 * @method static Segment                                                   find(object|array|mixed $criteria)
 * @method static Segment                                                   findOrCreate(array $attributes)
 * @method static Segment                                                   first(string $sortedField = 'id')
 * @method static Segment                                                   last(string $sortedField = 'id')
 * @method static Segment                                                   random(array $attributes = [])
 * @method static Segment                                                   randomOrCreate(array $attributes = [])
 * @method static SegmentRepository                                         repository()
 * @method static \demosplan\DemosPlanCoreBundle\Entity\Statement\Segment[] all()
 * @method static \demosplan\DemosPlanCoreBundle\Entity\Statement\Segment[] createMany(int $number, array|callable $attributes = [])
 * @method static \demosplan\DemosPlanCoreBundle\Entity\Statement\Segment[] createSequence(iterable|callable $sequence)
 * @method static \demosplan\DemosPlanCoreBundle\Entity\Statement\Segment[] findBy(array $attributes)
 * @method static \demosplan\DemosPlanCoreBundle\Entity\Statement\Segment[] randomRange(int $min, int $max, array $attributes = [])
 * @method static \demosplan\DemosPlanCoreBundle\Entity\Statement\Segment[] randomSet(int $number, array $attributes = [])
 */
final class SegmentFactory extends StatementFactory
{
    public static function class(): string
    {
        return Segment::class;
    }

    protected function defaults(): array|callable
    {
        $defaults = parent::defaults();

        $defaults['orderInProcedure'] = 1;
        $defaults['parentStatementOfSegment'] = StatementFactory::new(['procedure' => $defaults['procedure']]);
        $defaults['place'] = PlaceFactory::new(['procedure' => $defaults['procedure']]);

        return $defaults;
    }
}
