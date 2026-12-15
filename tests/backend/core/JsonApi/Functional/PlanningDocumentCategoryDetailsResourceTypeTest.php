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
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Document\ElementsFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\Document\Elements;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\ResourceTypes\PlanningDocumentCategoryDetailsResourceType;
use Tests\Base\FunctionalTestCase;

class PlanningDocumentCategoryDetailsResourceTypeTest extends FunctionalTestCase
{
    protected ?PlanningDocumentCategoryDetailsResourceType $sut = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(PlanningDocumentCategoryDetailsResourceType::class);
    }

    public function testOwnerListsAllElementsOfCurrentProcedureOnly(): void
    {
        // Arrange
        $procedure = $this->getProcedureReference(LoadProcedureData::TESTPROCEDURE);
        $enabledElement = $this->createElement($procedure, true);
        $disabledElement = $this->createElement($procedure, false);
        $foreignElement = $this->createElement($this->createProcedure(), true);

        $this->logIn($this->getUserReference(LoadUserData::TEST_USER_PLANNER_AND_PUBLIC_INTEREST_BODY));
        $this->setCurrentProcedure($procedure);

        // Act
        $elementIds = $this->listElementIds();

        // Assert
        self::assertContains($enabledElement->getId(), $elementIds);
        self::assertContains($disabledElement->getId(), $elementIds);
        self::assertNotContains($foreignElement->getId(), $elementIds);
    }

    public function testNonOwnerListsEnabledElementsOfCurrentProcedureOnly(): void
    {
        // Arrange
        $procedure = $this->createProcedure();
        $enabledElement = $this->createElement($procedure, true);
        $disabledElement = $this->createElement($procedure, false);
        $foreignElement = $this->createElement($this->createProcedure(), true);

        $this->logIn($this->createUser());
        $this->setCurrentProcedure($procedure);

        // Act
        $elementIds = $this->listElementIds();

        // Assert
        self::assertContains($enabledElement->getId(), $elementIds);
        self::assertNotContains($disabledElement->getId(), $elementIds);
        self::assertNotContains($foreignElement->getId(), $elementIds);
    }

    public function testListWithoutProcedureContextIsEmpty(): void
    {
        // Arrange
        $this->createElement($this->createProcedure(), true);
        $this->logIn($this->createUser());

        // Act
        $elementIds = $this->listElementIds();

        // Assert
        self::assertSame([], $elementIds);
    }

    private function createProcedure(): Procedure
    {
        /** @var Procedure $procedure */
        $procedure = ProcedureFactory::createOne()->_real();

        return $procedure;
    }

    private function createUser(): User
    {
        /** @var User $user */
        $user = UserFactory::createOne(['deleted' => false])->_real();

        return $user;
    }

    private function createElement(Procedure $procedure, bool $enabled): Elements
    {
        /** @var Elements $element */
        $element = ElementsFactory::createOne([
            'procedure' => $procedure,
            'enabled'   => $enabled,
        ])->_real();

        return $element;
    }

    private function setCurrentProcedure(Procedure $procedure): void
    {
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($procedure);
    }

    /**
     * @return list<string>
     */
    private function listElementIds(): array
    {
        return array_map(
            static fn (Elements $element): string => $element->getId(),
            $this->sut->getEntities([], [])
        );
    }
}
