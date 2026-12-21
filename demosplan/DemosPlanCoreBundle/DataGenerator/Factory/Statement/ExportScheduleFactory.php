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

use DateTime;
use demosplan\DemosPlanCoreBundle\Entity\Statement\ExportSchedule;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ExportSchedule>
 */
final class ExportScheduleFactory extends PersistentObjectFactory
{
    protected function defaults(): array
    {
        $parameters = '{}';

        return [
            'userId'         => self::faker()->uuid(),
            'procedureId'    => self::faker()->uuid(),
            'parameters'     => $parameters,
            'parametersHash' => hash('sha256', $parameters),
            'frequency'      => ExportSchedule::FREQUENCY_DAILY,
            'nextRunAt'      => new DateTime('tomorrow'),
        ];
    }

    public static function class(): string
    {
        return ExportSchedule::class;
    }
}
