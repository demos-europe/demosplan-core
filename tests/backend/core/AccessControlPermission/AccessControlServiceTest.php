<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\AccessControlPermission;

use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaStatusInCustomerInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\OrgaTypeInterface;
use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\CustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\OrgaStatusInCustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\OrgaTypeFactory;
use demosplan\DemosPlanCoreBundle\Entity\Permission\AccessControl;
use demosplan\DemosPlanCoreBundle\Entity\User\Customer;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\OrgaStatusInCustomer;
use demosplan\DemosPlanCoreBundle\Entity\User\OrgaType;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Logic\Permission\AccessControlService;
use demosplan\DemosPlanCoreBundle\Logic\User\RoleHandler;
use demosplan\DemosPlanCoreBundle\Resources\config\GlobalConfig;
use Tests\Base\UnitTestCase;

use function Zenstruck\Foundry\Persistence\save;

class AccessControlServiceTest extends UnitTestCase
{
    /**
     * @var AccessControlService|null
     */
    protected $sut;

    protected ?RoleHandler $roleHandler;

    protected ?GlobalConfig $globalConfig;

    private ?Orga $testOrga;

    private ?Role $testRole;

    private ?Customer $testCustomer;

    private ?OrgaType $testOrgaType;

    private ?OrgaStatusInCustomer $testOrgaStatusInCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = $this->getContainer()->get(AccessControlService::class);

        $this->roleHandler = $this->getContainer()->get(RoleHandler::class);
        $this->globalConfig = $this->getContainer()->get(GlobalConfig::class);

        $this->testRole = $this->roleHandler->getUserRolesByCodes([RoleInterface::PRIVATE_PLANNING_AGENCY])[0];

        $this->testOrgaType = OrgaTypeFactory::createOne();
        $this->testOrgaType->setName(OrgaTypeInterface::PLANNING_AGENCY);
        save($this->testOrgaType);

        $this->testOrga = OrgaFactory::createOne();
        $this->testCustomer = CustomerFactory::createOne();
        $this->testCustomer->setSubdomain('access-control-test-customer');
        save($this->testCustomer);

        $this->testOrgaStatusInCustomer = OrgaStatusInCustomerFactory::createOne();

        $this->testOrgaStatusInCustomer->setOrga($this->testOrga);
        save($this->testOrgaStatusInCustomer);

        $this->testOrgaStatusInCustomer->setCustomer($this->testCustomer);
        save($this->testOrgaStatusInCustomer);

        $this->testOrgaStatusInCustomer->setOrgaType($this->testOrgaType);
        save($this->testOrgaStatusInCustomer);

        $this->testOrgaStatusInCustomer->setStatus(OrgaStatusInCustomerInterface::STATUS_ACCEPTED);
        save($this->testOrgaStatusInCustomer);

        $this->testOrga->addStatusInCustomer($this->testOrgaStatusInCustomer);
        save($this->testOrga);
    }

    public function testCreatePermission(): void
    {
        // Arrange
        $permissionToCheck = 'my_permission';

        // Act
        $accessControlPermission = $this->sut->createPermission($permissionToCheck, $this->testOrga, $this->testCustomer, $this->testRole);

        // Assert
        self::assertInstanceOf(AccessControl::class, $accessControlPermission);
        self::assertSame($permissionToCheck, $accessControlPermission->getPermissionName());
    }

    public function testDuplicatePermissionCreationReturnsExistingPermission(): void
    {
        $permissionToCheck = 'my_permission';
        $firstPermission = $this->sut->createPermission($permissionToCheck, $this->testOrga, $this->testCustomer, $this->testRole);
        $secondPermission = $this->sut->createPermission($permissionToCheck, $this->testOrga, $this->testCustomer, $this->testRole);

        self::assertInstanceOf(AccessControl::class, $secondPermission);
        self::assertSame($firstPermission->getId(), $secondPermission->getId());
    }

    public function testGetPermissions(): void
    {
        // Arrange
        $permissionToCheckA = 'my_permission_a';
        $permissionToCheckB = 'my_permission_b';
        $roleCodes = [RoleInterface::PRIVATE_PLANNING_AGENCY];

        // Act
        $permissions = $this->sut->getPermissions($this->testOrga, $this->testCustomer, $roleCodes);

        // Assert
        self::assertEmpty($permissions);

        // Arrange
        $this->sut->createPermission($permissionToCheckA, $this->testOrga, $this->testCustomer, $this->testRole);
        $this->sut->createPermission($permissionToCheckB, $this->testOrga, $this->testCustomer, $this->testRole);

        // Act
        $permissions = $this->sut->getPermissions($this->testOrga, $this->testCustomer, [RoleInterface::PRIVATE_PLANNING_AGENCY]);

        // Assert
        self::assertIsArray($permissions);
        self::assertCount(2, $permissions);
    }

    public function testHasPermission(): void
    {
        // Arrange
        $permissionToCheck = 'my_permission';
        $roleCodes = [RoleInterface::PRIVATE_PLANNING_AGENCY];

        // Act
        $hasPermission = $this->sut->permissionExist($permissionToCheck, $this->testOrga, $this->testCustomer, $roleCodes);

        // Assert
        self::assertFalse($hasPermission);

        // Arrange
        $this->sut->createPermission($permissionToCheck, $this->testOrga, $this->testCustomer, $this->testRole);

        // Act
        $hasPermission = $this->sut->permissionExist($permissionToCheck, $this->testOrga, $this->testCustomer, $roleCodes);

        // Assert
        self::assertTrue($hasPermission);
    }

    public function testDoesNotHavePermissionCreateProceduresPermission(): void
    {
        // Arrange
        $permissionToCheck = AccessControlService::CREATE_PROCEDURES_PERMISSION;
        $roleCodes = [RoleInterface::PRIVATE_PLANNING_AGENCY];
        $this->testOrgaType->setName(OrgaTypeInterface::PUBLIC_AGENCY);
        save($this->testOrgaType);

        $this->testOrgaStatusInCustomer->setOrgaType($this->testOrgaType);
        save($this->testOrgaStatusInCustomer);

        // Act
        $hasPermission = $this->sut->permissionExist($permissionToCheck, $this->testOrga, $this->testCustomer, $roleCodes);

        // Assert
        self::assertFalse($hasPermission);

        // Arrange
        $this->sut->createPermission($permissionToCheck, $this->testOrga, $this->testCustomer, $this->testRole);

        // Act
        $hasPermission = $this->sut->checkPermissionForOrgaType($permissionToCheck, $this->testOrga, $this->testCustomer);

        // Assert
        self::assertFalse($hasPermission);
    }

    public function testHasPermissionCreateProceduresPermission(): void
    {
        // Arrange
        $permissionToCheck = AccessControlService::CREATE_PROCEDURES_PERMISSION;
        $roleCodes = [RoleInterface::PRIVATE_PLANNING_AGENCY];

        // Act
        $hasPermission = $this->sut->permissionExist($permissionToCheck, $this->testOrga, $this->testCustomer, $roleCodes);

        // Assert
        self::assertFalse($hasPermission);

        // Arrange
        $this->sut->createPermission($permissionToCheck, $this->testOrga, $this->testCustomer, $this->testRole);

        // Act
        $hasPermission = $this->sut->permissionExist($permissionToCheck, $this->testOrga, $this->testCustomer, $roleCodes);

        // Assert
        self::assertTrue($hasPermission);
    }
}
