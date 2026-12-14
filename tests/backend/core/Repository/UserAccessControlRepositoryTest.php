<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Repository;

use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\CustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\Permission\UserAccessControl;
use demosplan\DemosPlanCoreBundle\Entity\User\Customer;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\User\RoleHandler;
use demosplan\DemosPlanCoreBundle\Repository\UserAccessControlRepository;
use Tests\Base\FunctionalTestCase;

class UserAccessControlRepositoryTest extends FunctionalTestCase
{
    /**
     * @var UserAccessControlRepository|null
     */
    protected $sut;

    private ?User $testUser;
    private ?User $testUser2;
    private ?Orga $testOrga;
    private ?Customer $testCustomer;
    private ?Role $testRole;
    private ?RoleHandler $roleHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = $this->getEntityManager()->getRepository(UserAccessControl::class);
        $this->roleHandler = $this->getContainer()->get(RoleHandler::class);
        $this->testRole = $this->roleHandler->getUserRolesByCodes([RoleInterface::PRIVATE_PLANNING_AGENCY])[0];

        $this->testCustomer = CustomerFactory::createOne();
        $this->testOrga = OrgaFactory::createOne();
        $this->testUser = UserFactory::createOne();
        $this->testUser2 = UserFactory::createOne();
    }

    public function testFindPermissionsByUserAndRoles(): void
    {
        // Arrange
        $permission1 = 'feature_statement_bulk_edit';
        $permission2 = 'feature_procedure_planning_area_match';

        $userAccessControl1 = new UserAccessControl();
        $userAccessControl1->setUser($this->testUser);
        $userAccessControl1->setOrganisation($this->testOrga);
        $userAccessControl1->setCustomer($this->testCustomer);
        $userAccessControl1->setRole($this->testRole);
        $userAccessControl1->setPermission($permission1);

        $userAccessControl2 = new UserAccessControl();
        $userAccessControl2->setUser($this->testUser);
        $userAccessControl2->setOrganisation($this->testOrga);
        $userAccessControl2->setCustomer($this->testCustomer);
        $userAccessControl2->setRole($this->testRole);
        $userAccessControl2->setPermission($permission2);

        $this->getEntityManager()->persist($userAccessControl1);
        $this->getEntityManager()->persist($userAccessControl2);
        $this->getEntityManager()->flush();

        // Act
        $permissions = $this->sut->getPermissionsByUserAndRoles(
            $this->testUser,
            $this->testOrga,
            $this->testCustomer,
            [$this->testRole]
        );

        // Assert
        self::assertCount(2, $permissions);
        self::assertContainsOnlyInstancesOf(UserAccessControl::class, $permissions);

        $permissionNames = array_map(fn ($p) => $p->getPermission(), $permissions);
        self::assertContains($permission1, $permissionNames);
        self::assertContains($permission2, $permissionNames);
    }

    public function testFindPermissionsByUserRespectsOrganizationBoundaries(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';
        $differentOrga = OrgaFactory::createOne();

        $userAccessControl = new UserAccessControl();
        $userAccessControl->setUser($this->testUser);
        $userAccessControl->setOrganisation($differentOrga);
        $userAccessControl->setCustomer($this->testCustomer);
        $userAccessControl->setRole($this->testRole);
        $userAccessControl->setPermission($permission);

        $this->getEntityManager()->persist($userAccessControl);
        $this->getEntityManager()->flush();

        // Act - Query for different organization
        $permissions = $this->sut->getPermissionsByUserAndRoles(
            $this->testUser,
            $this->testOrga, // Different org than the permission
            $this->testCustomer,
            [$this->testRole]
        );

        // Assert - Should be empty due to organization boundary
        self::assertEmpty($permissions);
    }

    public function testFindPermissionsByUserHandlesCustomerFiltering(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';
        $differentCustomer = CustomerFactory::createOne();

        $userAccessControl = new UserAccessControl();
        $userAccessControl->setUser($this->testUser);
        $userAccessControl->setOrganisation($this->testOrga);
        $userAccessControl->setCustomer($differentCustomer);
        $userAccessControl->setRole($this->testRole);
        $userAccessControl->setPermission($permission);

        $this->getEntityManager()->persist($userAccessControl);
        $this->getEntityManager()->flush();

        // Act - Query for different customer
        $permissions = $this->sut->getPermissionsByUserAndRoles(
            $this->testUser,
            $this->testOrga,
            $this->testCustomer, // Different customer than the permission
            [$this->testRole]
        );

        // Assert - Should be empty due to customer boundary
        self::assertEmpty($permissions);
    }

    public function testFindByUser(): void
    {
        // Arrange
        $permission1 = 'feature_statement_bulk_edit';
        $permission2 = 'feature_procedure_planning_area_match';

        $userAccessControl1 = new UserAccessControl();
        $userAccessControl1->setUser($this->testUser);
        $userAccessControl1->setOrganisation($this->testOrga);
        $userAccessControl1->setCustomer($this->testCustomer);
        $userAccessControl1->setRole($this->testRole);
        $userAccessControl1->setPermission($permission1);

        $userAccessControl2 = new UserAccessControl();
        $userAccessControl2->setUser($this->testUser2); // Different user
        $userAccessControl2->setOrganisation($this->testOrga);
        $userAccessControl2->setCustomer($this->testCustomer);
        $userAccessControl2->setRole($this->testRole);
        $userAccessControl2->setPermission($permission2);

        $this->getEntityManager()->persist($userAccessControl1);
        $this->getEntityManager()->persist($userAccessControl2);
        $this->getEntityManager()->flush();

        // Act
        $permissions = $this->sut->findByUser($this->testUser);

        // Assert - Should only return permissions for testUser
        self::assertCount(1, $permissions);
        self::assertSame($permission1, $permissions[0]->getPermission());
        self::assertSame($this->testUser, $permissions[0]->getUser());
    }

    public function testPermissionExists(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        $userAccessControl = new UserAccessControl();
        $userAccessControl->setUser($this->testUser);
        $userAccessControl->setOrganisation($this->testOrga);
        $userAccessControl->setCustomer($this->testCustomer);
        $userAccessControl->setRole($this->testRole);
        $userAccessControl->setPermission($permission);

        $this->getEntityManager()->persist($userAccessControl);
        $this->getEntityManager()->flush();

        // Act & Assert
        self::assertTrue($this->sut->permissionExists(
            $permission,
            $this->testUser,
            $this->testOrga,
            $this->testCustomer,
            $this->testRole
        ));

        self::assertFalse($this->sut->permissionExists(
            'non_existent_permission',
            $this->testUser,
            $this->testOrga,
            $this->testCustomer,
            $this->testRole
        ));
    }

    public function testFindByOrgaCustomerPermissionAndRolesReturnsMatchingGrants(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        $userAccessControl = new UserAccessControl();
        $userAccessControl->setUser($this->testUser);
        $userAccessControl->setOrganisation($this->testOrga);
        $userAccessControl->setCustomer($this->testCustomer);
        $userAccessControl->setRole($this->testRole);
        $userAccessControl->setPermission($permission);

        $this->getEntityManager()->persist($userAccessControl);
        $this->getEntityManager()->flush();

        // Act
        $grants = $this->sut->findByOrgaCustomerPermissionAndRoles(
            $this->testOrga,
            $this->testCustomer,
            $permission,
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertCount(1, $grants);
        self::assertSame($this->testUser, $grants[0]->getUser());
    }

    public function testFindByOrgaCustomerPermissionAndRolesFiltersByRoleCode(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';
        $differentRole = $this->roleHandler->getUserRolesByCodes([RoleInterface::PUBLIC_AGENCY_WORKER])[0];

        $userAccessControl = new UserAccessControl();
        $userAccessControl->setUser($this->testUser);
        $userAccessControl->setOrganisation($this->testOrga);
        $userAccessControl->setCustomer($this->testCustomer);
        $userAccessControl->setRole($differentRole);
        $userAccessControl->setPermission($permission);

        $this->getEntityManager()->persist($userAccessControl);
        $this->getEntityManager()->flush();

        // Act - query only for testRole, not the role the grant was actually created with
        $grants = $this->sut->findByOrgaCustomerPermissionAndRoles(
            $this->testOrga,
            $this->testCustomer,
            $permission,
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertEmpty($grants);
    }

    public function testFindByOrgaCustomerPermissionAndRolesRespectsOrgaBoundary(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';
        $differentOrga = OrgaFactory::createOne();

        $userAccessControl = new UserAccessControl();
        $userAccessControl->setUser($this->testUser);
        $userAccessControl->setOrganisation($differentOrga);
        $userAccessControl->setCustomer($this->testCustomer);
        $userAccessControl->setRole($this->testRole);
        $userAccessControl->setPermission($permission);

        $this->getEntityManager()->persist($userAccessControl);
        $this->getEntityManager()->flush();

        // Act - query for testOrga, not the orga the grant was actually created for
        $grants = $this->sut->findByOrgaCustomerPermissionAndRoles(
            $this->testOrga,
            $this->testCustomer,
            $permission,
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertEmpty($grants);
    }

    public function testFindByOrgaCustomerPermissionAndRolesReturnsEmptyArrayForEmptyRoleCodes(): void
    {
        // Act
        $grants = $this->sut->findByOrgaCustomerPermissionAndRoles(
            $this->testOrga,
            $this->testCustomer,
            'feature_statement_bulk_edit',
            []
        );

        // Assert
        self::assertSame([], $grants);
    }
}
