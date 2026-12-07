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

use demosplan\DemosPlanCoreBundle\Entity\Procedure\StatementFormDefinition;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<StatementFormDefinition>
 */
final class StatementFormDefinitionFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return StatementFormDefinition::class;
    }

    protected function defaults(): array|callable
    {
        return [];
    }

    protected function initialize(): static
    {
        return $this->afterInstantiate(function (): void {
            // The constructor already creates default field definitions
            // No additional initialization needed
        });
    }
}
