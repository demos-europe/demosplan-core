<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Functional;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\EventListener\FragmentListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Tests\Base\FunctionalTestCase;

class FragmentListenerTest extends FunctionalTestCase
{
    public function testFragmentListenerIsNotRegistered(): void
    {
        $dispatcher = $this->getContainer()->get(EventDispatcherInterface::class);

        foreach ($dispatcher->getListeners(KernelEvents::REQUEST) as $listener) {
            $callable = \is_array($listener) ? $listener[0] : $listener;
            self::assertNotInstanceOf(FragmentListener::class, $callable);
        }
    }
}
