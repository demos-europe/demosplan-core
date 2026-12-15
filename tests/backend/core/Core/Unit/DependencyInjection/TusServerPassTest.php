<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Unit\DependencyInjection;

use demosplan\DemosPlanCoreBundle\DependencyInjection\Compiler\TusServerPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use TusPhp\Tus\Server;

class TusServerPassTest extends TestCase
{
    public function testSetsMaxUploadSizeOnServer(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(Server::class, new Definition(Server::class));
        $container->setParameter('tus_max_upload_size', 1024);

        (new TusServerPass())->process($container);

        self::assertSame(
            [['setMaxUploadSize', ['%tus_max_upload_size%']]],
            $container->getDefinition(Server::class)->getMethodCalls()
        );
    }

    public function testSkipsWithoutServerDefinition(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('tus_max_upload_size', 1024);

        (new TusServerPass())->process($container);

        self::assertFalse($container->hasDefinition(Server::class));
    }
}
