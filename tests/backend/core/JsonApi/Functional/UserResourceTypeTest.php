<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi\Functional;

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadProcedureData;
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\ResourceTypes\UserResourceType;
use Tests\Base\FunctionalTestCase;

class UserResourceTypeTest extends FunctionalTestCase
{
    protected ?UserResourceType $sut = null;

    private ?User $planner = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(UserResourceType::class);
        $this->planner = $this->loginTestUser(LoadUserData::TEST_USER_PLANNER_AND_PUBLIC_INTEREST_BODY);
        $this->enablePermissions(['feature_json_api_user']);
        $this->currentUserService->getPermissions()->disablePermissions(['area_manage_users']);
    }

    public function testDirectAccessIsDeniedWhenAuthorizedInCurrentProcedure(): void
    {
        // Arrange
        $this->setCurrentProcedure();

        // Act / Assert
        self::assertFalse($this->sut->isListAllowed());
        self::assertFalse($this->sut->isGetAllowed());
        self::assertFalse($this->sut->isUpdateAllowed());
    }

    public function testDirectAccessIsAllowedWithUserManagementInCurrentProcedure(): void
    {
        // Arrange
        $this->setCurrentProcedure();
        $this->currentUserService->getPermissions()->enablePermissions(['area_manage_users']);

        // Act / Assert
        self::assertTrue($this->sut->isListAllowed());
        self::assertTrue($this->sut->isGetAllowed());
    }

    public function testListOutsideProcedureContainsOnlyCurrentUser(): void
    {
        // Arrange
        UserFactory::createOne(['deleted' => false]);

        // Act
        $userIds = array_map(
            static fn (User $user): string => $user->getId(),
            $this->sut->getEntities([], [])
        );

        // Assert
        self::assertTrue($this->sut->isListAllowed());
        self::assertSame([$this->planner->getId()], $userIds);
    }

    public function testContactDataOfOtherUsersIsNotReadable(): void
    {
        // Arrange
        /** @var User $otherUser */
        $otherUser = UserFactory::createOne([
            'deleted' => false,
            'email'   => 'other-user@example.invalid',
            'login'   => 'other-user@example.invalid',
        ])->_real();
        $attributes = $this->sut->getReadability()->getAttributes();

        // Act / Assert
        self::assertNull($attributes['email']->getValue($otherUser));
        self::assertNull($attributes['login']->getValue($otherUser));
        self::assertSame($this->planner->getEmail(), $attributes['email']->getValue($this->planner));
        self::assertSame($this->planner->getLogin(), $attributes['login']->getValue($this->planner));
    }

    public function testContactDataOfOtherUsersIsReadableWithUserManagement(): void
    {
        // Arrange
        $this->currentUserService->getPermissions()->enablePermissions(['area_manage_users']);
        /** @var User $otherUser */
        $otherUser = UserFactory::createOne([
            'deleted' => false,
            'email'   => 'other-user@example.invalid',
            'login'   => 'other-user@example.invalid',
        ])->_real();
        $attributes = $this->sut->getReadability()->getAttributes();

        // Act / Assert
        self::assertSame('other-user@example.invalid', $attributes['email']->getValue($otherUser));
        self::assertSame('other-user@example.invalid', $attributes['login']->getValue($otherUser));
    }

    private function setCurrentProcedure(): void
    {
        $procedure = $this->getProcedureReference(LoadProcedureData::TESTPROCEDURE);
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($procedure);
    }
}
