<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\User\Functional;

use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\User\UserMapperDataportGatewaySHStatic;
use demosplan\DemosPlanCoreBundle\ValueObject\Credentials;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Tests\Base\FunctionalTestCase;

class UserMapperDataportGatewaySHTest extends FunctionalTestCase
{
    private const CITIZEN_TOKEN = 'aca4a800-7172-11e4-82f8-0800200c9a66';

    /**
     * @var UserMapperDataportGatewaySHStatic|null
     */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $this->sut = $this->getContainer()->get(UserMapperDataportGatewaySHStatic::class);
        $this->sut->setRequestStack($requestStack);
    }

    public function testFirstCitizenLoginStoresCompleteAddress(): void
    {
        $user = $this->loginCitizen();

        self::assertSame('Haven Row', $user->getStreet());
        self::assertSame('1', $user->getHouseNumber());
        self::assertSame('11122', $user->getPostalcode());
        self::assertSame('Watford', $user->getCity());
    }

    public function testRepeatedCitizenLoginKeepsAddress(): void
    {
        $firstLoginUser = $this->loginCitizen();
        $user = $this->loginCitizen();

        self::assertSame($firstLoginUser->getId(), $user->getId());
        self::assertSame('Haven Row', $user->getStreet());
        self::assertSame('1', $user->getHouseNumber());
    }

    private function loginCitizen(): User
    {
        $credentials = new Credentials();
        $credentials->setToken(self::CITIZEN_TOKEN);
        $credentials->lock();

        $user = $this->sut->getValidUser($credentials);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }
}
