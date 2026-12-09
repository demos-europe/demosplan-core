<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Exception;

use RuntimeException;

/**
 * Thrown if running the database migrations did not finish successfully.
 */
class MigrationFailedException extends RuntimeException
{
    public static function nonZeroExitCode(int $exitCode): self
    {
        return new self("dplan:migrate exited with code {$exitCode}");
    }
}
