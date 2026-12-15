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
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Exception\AccessDeniedException;
use demosplan\DemosPlanCoreBundle\Logic\Statement\DraftStatementHandler;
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
        $procedure = ProcedureFactory::createOne()->_real();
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
        $otherProcedure = ProcedureFactory::createOne()->_real();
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

    private function newOrga(): Orga
    {
        /** @var Orga $orga */
        $orga = OrgaFactory::createOne()->_real();

        return $orga;
    }

    private function newUser(): User
    {
        /** @var User $user */
        $user = UserFactory::createOne()->_real();

        return $user;
    }

    private function createDraft(Procedure $procedure, Orga $organisation, User $user): string
    {
        return DraftStatementFactory::createOne([
            'procedure'    => $procedure,
            'organisation' => $organisation,
            'user'         => $user,
            'deleted'      => false,
        ])->_real()->getId();
    }
}
