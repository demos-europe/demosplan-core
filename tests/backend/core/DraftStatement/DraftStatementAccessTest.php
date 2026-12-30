<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\DraftStatement;

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\DraftStatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\AnonymousUser;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Exception\AccessDeniedException;
use demosplan\DemosPlanCoreBundle\Logic\Statement\DraftStatementHandler;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Tests\Base\FunctionalTestCase;

class DraftStatementAccessTest extends FunctionalTestCase
{
    protected ?DraftStatementHandler $sut = null;

    private ?Procedure $procedure = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(DraftStatementHandler::class);

        /** @var Procedure $procedure */
        $procedure = ProcedureFactory::createOne();
        $this->procedure = $procedure;
    }

    public function testDraftOfOwnOrganisationIsAccessible(): void
    {
        // Arrange
        $user = $this->loginTestUser();
        $draftId = $this->createDraft($this->procedure, $user->getOrga(), $this->newUser());

        // Act / Assert
        self::assertTrue($this->sut->isDraftStatementAccessible($draftId, $this->procedure->getId()));
    }

    public function testDraftOfOtherOrganisationIsNotAccessible(): void
    {
        // Arrange
        $this->loginTestUser();
        $draftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());

        // Act / Assert
        self::assertFalse($this->sut->isDraftStatementAccessible($draftId, $this->procedure->getId()));
    }

    public function testDraftOfOtherProcedureIsNotAccessible(): void
    {
        // Arrange
        $user = $this->loginTestUser();
        /** @var Procedure $otherProcedure */
        $otherProcedure = ProcedureFactory::createOne();
        $draftId = $this->createDraft($otherProcedure, $user->getOrga(), $user);

        // Act / Assert
        self::assertFalse($this->sut->isDraftStatementAccessible($draftId, $this->procedure->getId()));
    }

    public function testPublicUserOnlyAccessesOwnDrafts(): void
    {
        // Arrange
        $citizen = $this->loginTestUser(LoadUserData::TEST_USER_CITIZEN);
        $otherCitizen = $this->getUserReference(LoadUserData::TEST_USER_CITIZEN2);
        $ownDraftId = $this->createDraft($this->procedure, $citizen->getOrga(), $citizen);
        $otherDraftId = $this->createDraft($this->procedure, $citizen->getOrga(), $otherCitizen);

        // Act / Assert
        self::assertTrue($this->sut->isDraftStatementAccessible($ownDraftId, $this->procedure->getId()));
        self::assertFalse($this->sut->isDraftStatementAccessible($otherDraftId, $this->procedure->getId()));
    }

    public function testAssertRejectsInaccessibleDraft(): void
    {
        // Arrange
        $this->loginTestUser();
        $draftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());

        // Assert
        $this->expectException(AccessDeniedException::class);

        // Act
        $this->sut->assertDraftStatementsAccessible([$draftId], $this->procedure->getId());
    }

    public function testAssertRejectsListContainingInaccessibleDraft(): void
    {
        // Arrange
        $user = $this->loginTestUser();
        $ownDraftId = $this->createDraft($this->procedure, $user->getOrga(), $user);
        $otherDraftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());

        // Assert
        $this->expectException(AccessDeniedException::class);

        // Act
        $this->sut->assertDraftStatementsAccessible([$ownDraftId, $otherDraftId], $this->procedure->getId());
    }

    public function testDefaultGuestUserAccessesNoDraftsWithItsUserId(): void
    {
        // Arrange
        $owner = $this->newUser();
        $draftId = $this->createDraft($this->procedure, $this->newOrga(), $owner);
        $guest = $this->getMockBuilder(User::class)->onlyMethods(['getId', 'isDefaultGuestUser', 'isPublicUser'])->getMock();
        $guest->method('getId')->willReturn($owner->getId());
        $guest->method('isDefaultGuestUser')->willReturn(true);
        $guest->method('isPublicUser')->willReturn(true);
        $this->logIn($guest);

        // Act / Assert
        self::assertFalse($this->sut->isDraftStatementAccessible($draftId, $this->procedure->getId()));
    }

    public function testDraftSubmittedInSessionIsExportable(): void
    {
        // Arrange
        $this->logIn(new AnonymousUser());
        $draftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());
        $session = new Session(new MockArraySessionStorage());
        $this->sut->rememberSubmittedDraftStatement($session, $draftId);

        // Act
        $this->sut->assertDraftStatementExportable($session, $draftId, $this->procedure->getId());

        // Assert
        $this->addToAssertionCount(1);
    }

    public function testDraftNotSubmittedInSessionIsNotExportableForGuest(): void
    {
        // Arrange
        $this->logIn(new AnonymousUser());
        $ownDraftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());
        $otherDraftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());
        $session = new Session(new MockArraySessionStorage());
        $this->sut->rememberSubmittedDraftStatement($session, $ownDraftId);

        // Assert
        $this->expectException(AccessDeniedException::class);

        // Act
        $this->sut->assertDraftStatementExportable($session, $otherDraftId, $this->procedure->getId());
    }

    public function testExportFallsBackToDraftAccess(): void
    {
        // Arrange
        $user = $this->loginTestUser();
        $ownDraftId = $this->createDraft($this->procedure, $user->getOrga(), $user);
        $otherDraftId = $this->createDraft($this->procedure, $this->newOrga(), $this->newUser());
        $session = new Session(new MockArraySessionStorage());
        $this->sut->assertDraftStatementExportable($session, $ownDraftId, $this->procedure->getId());

        // Assert
        $this->expectException(AccessDeniedException::class);

        // Act
        $this->sut->assertDraftStatementExportable($session, $otherDraftId, $this->procedure->getId());
    }

    public function testEmptyIdIsNotExportable(): void
    {
        // Arrange
        $this->loginTestUser();
        $session = new Session(new MockArraySessionStorage());
        $this->sut->rememberSubmittedDraftStatement($session, '');

        // Assert
        $this->expectException(AccessDeniedException::class);

        // Act
        $this->sut->assertDraftStatementExportable($session, '', $this->procedure->getId());
    }

    private function newOrga(): Orga
    {
        /** @var Orga $orga */
        $orga = OrgaFactory::createOne();

        return $orga;
    }

    private function newUser(): User
    {
        /** @var User $user */
        $user = UserFactory::createOne();

        return $user;
    }

    private function createDraft(Procedure $procedure, Orga $organisation, User $user): string
    {
        return DraftStatementFactory::createOne([
            'procedure'    => $procedure,
            'organisation' => $organisation,
            'user'         => $user,
            'deleted'      => false,
        ])->getId();
    }
}
