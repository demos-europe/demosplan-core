<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Functional\EventListener;

use Closure;
use demosplan\DemosPlanCoreBundle\EventListener\ExceptionEventSubscriber;
use ReflectionFunction;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Tests\Base\FunctionalTestCase;

class ExceptionEventSubscriberOrderTest extends FunctionalTestCase
{
    /**
     * Listeners on kernel.controller may throw (e.g. a guest without procedure access). If the
     * controller is not tracked by then, API requests get an HTML redirect instead of an API error.
     */
    public function testControllerIsTrackedBeforeAnyOtherApplicationControllerListener(): void
    {
        /** @var EventDispatcherInterface $dispatcher */
        $dispatcher = $this->getContainer()->get('event_dispatcher');

        $applicationListeners = array_values(array_filter(
            array_map($this->listenerClassAndMethod(...), $dispatcher->getListeners(KernelEvents::CONTROLLER)),
            static fn (array $listener): bool => str_starts_with($listener[0], 'demosplan\\')
        ));

        self::assertNotEmpty($applicationListeners);
        self::assertSame([ExceptionEventSubscriber::class, 'trackController'], $applicationListeners[0]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function listenerClassAndMethod(mixed $listener): array
    {
        // the traceable dispatcher wraps listeners in debug environments
        if (is_object($listener) && method_exists($listener, 'getWrappedListener')) {
            $listener = $listener->getWrappedListener();
        }
        if ($listener instanceof Closure) {
            $reflection = new ReflectionFunction($listener);

            return [$reflection->getClosureScopeClass()?->getName() ?? '', $reflection->getName()];
        }
        if (is_array($listener)) {
            return [is_object($listener[0]) ? $listener[0]::class : (string) $listener[0], (string) $listener[1]];
        }

        return [is_object($listener) ? $listener::class : '', '__invoke'];
    }
}
