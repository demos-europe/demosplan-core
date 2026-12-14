<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure;

use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedurePhaseDefinition;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ProcedurePhaseDefinition>
 */
final class ProcedurePhaseDefinitionFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ProcedurePhaseDefinition::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'name'            => self::faker()->words(3, true),
            'audience'        => 'internal',
            'permissionSet'   => 'write',
            'orderInAudience' => 1,
        ];
    }
}
