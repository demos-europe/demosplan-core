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

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\SecurityUser;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\EventListener\DemosPlanResponseEventSubscriber;
use Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorToken;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
use Tests\Base\FunctionalTestCase;

class DemosPlanResponseEventSubscriberTest extends FunctionalTestCase
{
    private const SESSION_KEY = '_security_main';

    protected ?DemosPlanResponseEventSubscriber $sut = null;
    protected ?EventDispatcherInterface $eventDispatcher = null;
    protected ?User $user = null;

    protected function setUp(): void
    {
        parent::setUp();

        $container = $this->getContainer();
        $this->sut = $container->get(DemosPlanResponseEventSubscriber::class);
        $this->eventDispatcher = $container->get('event_dispatcher');
        $this->user = UserFactory::createOne(['login' => 'response-subscriber@example.org']);
    }

    protected function tearDown(): void
    {
        $this->sut = null;
        $this->eventDispatcher = null;
        $this->user = null;

        parent::tearDown();
    }

    public function testSessionStoresSecurityUserInsteadOfUserEntity(): void
    {
        $this->tokenStorage->setToken(
            new PostAuthenticationToken($this->user, 'main', $this->user->getDplanRolesArray())
        );
        $request = $this->createRequestWithSession();

        $this->eventDispatcher->dispatch($this->createResponseEvent($request), KernelEvents::RESPONSE);

        $storedToken = unserialize($request->getSession()->get(self::SESSION_KEY));
        self::assertInstanceOf(SecurityUser::class, $storedToken->getUser());
        self::assertSame($this->user->getLogin(), $storedToken->getUser()->getUserIdentifier());
    }

    public function testTwoFactorTokenKeepsUserEntityForProviderPreparation(): void
    {
        $authenticatedToken = new PostAuthenticationToken($this->user, 'main', $this->user->getDplanRolesArray());
        $this->tokenStorage->setToken(new TwoFactorToken($authenticatedToken, null, 'main', ['email']));

        $this->sut->onKernelResponse($this->createResponseEvent($this->createRequestWithSession()));

        self::assertInstanceOf(User::class, $this->tokenStorage->getToken()->getUser());
    }

    private function createRequestWithSession(): Request
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $request->attributes->set('_security_firewall_run', self::SESSION_KEY);

        return $request;
    }

    private function createResponseEvent(Request $request): ResponseEvent
    {
        return new ResponseEvent(
            $this->createMock(HttpKernelInterface::class),
            $request,
            HttpKernelInterface::MAIN_REQUEST,
            new Response()
        );
    }
}
