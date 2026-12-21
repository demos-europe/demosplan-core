<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DependencyInjection\Compiler;

use RuntimeException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\YamlDumper;

use function file_put_contents;

/**
 * This Compiler pass dumps the yaml representation of the container.
 *
 * The dump is saved to kernel.logs_dir/container.yml
 */
class DumpYmlContainerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $yamlDumper = new YamlDumper($container);

        $logsDir = $container->getParameter('kernel.logs_dir');
        $outputFilename = $logsDir.'/container.yml';

        if (!is_dir($logsDir) && !mkdir($logsDir, 0o777, true) && !is_dir($logsDir)) {
            throw new RuntimeException(sprintf('Could not create log directory "%s".', $logsDir));
        }

        // local file is valid, no need for flysystem
        file_put_contents($outputFilename, $yamlDumper->dump());
    }
}
