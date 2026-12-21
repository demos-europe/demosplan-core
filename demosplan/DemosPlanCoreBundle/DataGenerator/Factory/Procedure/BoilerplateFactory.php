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

use demosplan\DemosPlanCoreBundle\Entity\Procedure\Boilerplate;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Boilerplate>
 */
final class BoilerplateFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Boilerplate::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'procedure' => ProcedureFactory::new(),
            'title'     => self::faker()->words(3, true),
            'text'      => self::faker()->paragraph(),
            'verified'  => false,
        ];
    }
}
