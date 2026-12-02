<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Tools;

use demosplan\DemosPlanCoreBundle\Tools\SessionLockReleaser;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\MockFileSessionStorage;
use Tests\Base\UnitTestCase;

class SessionLockReleaserTest extends UnitTestCase
{
    public function testReleaseWithoutRequestDoesNothing(): void
    {
        SessionLockReleaser::release(new RequestStack());

        $this->addToAssertionCount(1);
    }

    public function testReleaseSavesSessionOfRealRequest(): void
    {
        [$requestStack, $session] = $this->createStackWithStartedSession(false);

        SessionLockReleaser::release($requestStack);

        self::assertFalse($session->isStarted());
    }

    public function testReleaseSkipsSyntheticRequestAndRepeatedCallsStaySafe(): void
    {
        [$requestStack, $session] = $this->createStackWithStartedSession(true);

        SessionLockReleaser::release($requestStack);
        SessionLockReleaser::release($requestStack);

        self::assertTrue($session->isStarted());
    }

    public function testRunReleasesSessionDuringCallAndReopensItAfterwards(): void
    {
        [$requestStack, $session] = $this->createStackWithStartedSession(false);
        $startedDuringCall = null;

        $result = SessionLockReleaser::run($requestStack, static function () use ($session, &$startedDuringCall): string {
            $startedDuringCall = $session->isStarted();

            return 'result';
        });

        self::assertSame('result', $result);
        self::assertFalse($startedDuringCall);
        self::assertTrue($session->isStarted());
    }

    public function testRunReopensSessionWhenCallThrows(): void
    {
        [$requestStack, $session] = $this->createStackWithStartedSession(false);

        try {
            SessionLockReleaser::run($requestStack, static function (): void {
                throw new RuntimeException('blocking call failed');
            });
            self::fail('Exception expected');
        } catch (RuntimeException) {
            self::assertTrue($session->isStarted());
        }
    }

    public function testRunSkipsSyntheticRequest(): void
    {
        [$requestStack, $session] = $this->createStackWithStartedSession(true);
        $startedDuringCall = null;

        SessionLockReleaser::run($requestStack, static function () use ($session, &$startedDuringCall): void {
            $startedDuringCall = $session->isStarted();
        });

        self::assertTrue($startedDuringCall);
        self::assertTrue($session->isStarted());
    }

    public function testFlashMessageAddedAfterRunSurvivesSessionRestart(): void
    {
        $session = new Session(new MockFileSessionStorage(sys_get_temp_dir().'/session-lock-releaser-test'));
        $session->start();
        $flashBag = $session->getFlashBag();
        $request = new Request();
        $request->setSession($session);
        $requestStack = new RequestStack();
        $requestStack->push($request);

        SessionLockReleaser::run($requestStack, static fn (): string => 'blocking call');
        $flashBag->add('confirm', 'confirm.import');

        self::assertSame(['confirm' => ['confirm.import']], $session->getFlashBag()->all());
    }

    /**
     * @return array{0: RequestStack, 1: Session}
     */
    private function createStackWithStartedSession(bool $synthetic): array
    {
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        $request = new Request();
        $request->setSession($session);
        if ($synthetic) {
            SessionLockReleaser::markSynthetic($request);
        }
        $requestStack = new RequestStack();
        $requestStack->push($request);

        return [$requestStack, $session];
    }
}
