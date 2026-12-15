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

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use TusPhp\Tus\Server;

/**
 * Applies the configured maximum upload size to the tus server, which the tus bundle does not wire itself.
 */
class TusServerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(Server::class) || !$container->hasParameter('tus_max_upload_size')) {
            return;
        }

        $container->getDefinition(Server::class)
            ->addMethodCall('setMaxUploadSize', ['%tus_max_upload_size%']);
    }
}
