<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\CustomField;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\CustomFields\CustomFieldConfigurationFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\User\CustomerService;
use demosplan\DemosPlanCoreBundle\Repository\CustomFieldConfigurationRepository;
use demosplan\DemosPlanCoreBundle\ResourceTypes\CustomFieldResourceType;
use demosplan\DemosPlanCoreBundle\Utils\CustomField\Enum\CustomFieldSupportedEntity;
use EDT\Wrapping\Contracts\AccessException;
use Tests\Base\FunctionalTestCase;

class CustomFieldResourceTypeAccessTest extends FunctionalTestCase
{
    protected ?CustomFieldResourceType $sut = null;

    private ?Procedure $procedure = null;

    private ?CustomFieldConfigurationRepository $repository = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->loginTestUser();
        $this->sut = $this->getContainer()->get(CustomFieldResourceType::class);
        $this->repository = $this->getContainer()->get(CustomFieldConfigurationRepository::class);

        /** @var Procedure $procedure */
        $procedure = ProcedureFactory::createOne()->_real();
        $this->procedure = $procedure;
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($procedure);
    }

    public function testDeleteRemovesCustomFieldOfCurrentProcedure(): void
    {
        // Arrange
        $customFieldId = $this->createCustomField($this->procedure);

        // Act
        $this->sut->deleteEntity($customFieldId);

        // Assert
        self::assertNull($this->repository->find($customFieldId));
    }

    public function testDeleteRejectsCustomFieldOfOtherProcedure(): void
    {
        // Arrange
        /** @var Procedure $otherProcedure */
        $otherProcedure = ProcedureFactory::createOne()->_real();
        $customFieldId = $this->createCustomField($otherProcedure);

        // Act
        try {
            $this->sut->deleteEntity($customFieldId);
            self::fail('Expected AccessException');
        } catch (AccessException) {
            // Assert
            self::assertNotNull($this->repository->find($customFieldId));
        }
    }

    public function testCreationSourceMustMatchCurrentProcedure(): void
    {
        /** @var Procedure $otherProcedure */
        $otherProcedure = ProcedureFactory::createOne()->_real();

        $this->expectException(AccessException::class);

        $this->assertSourceAccessible(CustomFieldSupportedEntity::procedure->value, $otherProcedure->getId());
    }

    public function testCreationSourceMayBeCurrentProcedureOrCustomer(): void
    {
        $customerId = $this->getContainer()->get(CustomerService::class)->getCurrentCustomer()->getId();

        $this->assertSourceAccessible(CustomFieldSupportedEntity::procedure->value, $this->procedure->getId());
        $this->assertSourceAccessible(CustomFieldSupportedEntity::procedureTemplate->value, $this->procedure->getId());
        $this->assertSourceAccessible(CustomFieldSupportedEntity::customer->value, $customerId);

        $this->addToAssertionCount(3);
    }

    public function testCreationSourceRejectsOtherCustomer(): void
    {
        $this->expectException(AccessException::class);

        $this->assertSourceAccessible(CustomFieldSupportedEntity::customer->value, 'other-customer-id');
    }

    private function assertSourceAccessible(string $sourceEntity, string $sourceEntityId): void
    {
        $this->invokeProtectedMethod([$this->sut, 'assertSourceAccessible'], $sourceEntity, $sourceEntityId);
    }

    private function createCustomField(Procedure $procedure): string
    {
        return CustomFieldConfigurationFactory::new()
            ->withRelatedProcedure($procedure)
            ->asRadioButton('Color')
            ->create()
            ->getId();
    }
}
