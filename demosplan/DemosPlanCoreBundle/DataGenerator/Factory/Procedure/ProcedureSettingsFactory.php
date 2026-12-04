<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure;

use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureSettings;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ProcedureSettings>
 */
final class ProcedureSettingsFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ProcedureSettings::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'procedure'  => ProcedureFactory::new(),
            'mapExtent'  => self::faker()->randomFloat().','.self::faker()->randomFloat().','.self::faker()->randomFloat().','.self::faker()->randomFloat(),
            'coordinate' => self::faker()->randomFloat().','.self::faker()->randomFloat(),
        ];
    }

    public function withProcedure(ProcedureFactory $procedure): self
    {
        return $this->with(['procedure' => $procedure]);
    }
}
