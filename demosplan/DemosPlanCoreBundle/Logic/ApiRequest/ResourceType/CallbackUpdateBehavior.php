<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Logic\ApiRequest\ResourceType;

use EDT\Wrapping\EntityDataInterface;
use EDT\Wrapping\PropertyBehavior\FixedSetBehavior;
use EDT\Wrapping\PropertyBehavior\PropertyUpdatabilityInterface;

/**
 * Resource-level update behavior that runs on every update request, before the property behaviors,
 * with access to the whole request. Use it for checks spanning several attributes.
 *
 * @template TEntity of object
 *
 * @template-extends FixedSetBehavior<TEntity>
 *
 * @template-implements PropertyUpdatabilityInterface<never, TEntity>
 */
class CallbackUpdateBehavior extends FixedSetBehavior implements PropertyUpdatabilityInterface
{
    public function getEntityConditions(EntityDataInterface $entityData): array
    {
        return [];
    }
}
