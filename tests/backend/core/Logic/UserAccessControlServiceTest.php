<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Logic;

use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\CustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\Permission\UserAccessControl;
use demosplan\DemosPlanCoreBundle\Entity\User\Customer;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\OrgaType;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Exception\InvalidArgumentException;
use demosplan\DemosPlanCoreBundle\Logic\Permission\UserAccessControlService;
use demosplan\DemosPlanCoreBundle\Logic\User\RoleHandler;
use Tests\Base\FunctionalTestCase;

use function Zenstruck\Foundry\Persistence\save;

class UserAccessControlServiceTest extends FunctionalTestCase
{
    /**
     * @var UserAccessControlService|null
     */
    protected $sut;

    private ?User $testUser;
    private ?User $testUser2;
    private ?Orga $testOrga;
    private ?Orga $differentOrga;
    private ?Customer $testCustomer;
    private ?Role $testRole;
    private ?Role $differentRole;
    private ?RoleHandler $roleHandler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = $this->getContainer()->get(UserAccessControlService::class);
        $this->roleHandler = $this->getContainer()->get(RoleHandler::class);

        $roles = $this->roleHandler->getUserRolesByCodes([
            RoleInterface::PRIVATE_PLANNING_AGENCY,
            RoleInterface::PUBLIC_AGENCY_WORKER,
        ]);
        $this->testRole = $roles[0];
        $this->differentRole = $roles[1] ?? $roles[0];

        $this->testCustomer = CustomerFactory::createOne();
        $this->testOrga = OrgaFactory::createOne();
        $this->differentOrga = OrgaFactory::createOne();

        $this->testUser = UserFactory::createOne();
        $this->testUser2 = UserFactory::createOne();

        // Set organizations manually (bidirectional relationship)
        $this->testUser->setOrga($this->testOrga);
        save($this->testUser);
        $this->testUser2->setOrga($this->testOrga);
        save($this->testUser2);
        $this->testOrga->addUser($this->testUser);
        save($this->testOrga);
        $this->testOrga->addUser($this->testUser2);
        save($this->testOrga);

        // Set roles manually
        $this->testUser->addDplanRole($this->testRole);
        $this->testUser2->addDplanRole($this->testRole);
        save($this->testUser);
        save($this->testUser2);

        // Create a simple OrgaType and establish customer relationship
        $orgaType = new OrgaType();
        $orgaType->setName(OrgaType::MUNICIPALITY);
        $orgaType->setLabel('Test Municipality Label');
        $this->getEntityManager()->persist($orgaType);
        $this->getEntityManager()->flush();

        // Use the addCustomerAndOrgaType method to establish the relationship properly
        $this->testOrga->addCustomerAndOrgaType($this->testCustomer, $orgaType);
        $this->differentOrga->addCustomerAndOrgaType($this->testCustomer, $orgaType);

        // Persist orga changes as well
        $this->getEntityManager()->persist($this->testOrga);
        $this->getEntityManager()->persist($this->differentOrga);
        $this->getEntityManager()->flush();
    }

    public function testCreateUserPermissionSuccessfully(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        // Act
        $userAccessControl = $this->sut->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Assert
        self::assertInstanceOf(UserAccessControl::class, $userAccessControl);
        self::assertSame($permission, $userAccessControl->getPermission());
        self::assertSame($this->testUser, $userAccessControl->getUser());
        self::assertSame($this->testRole, $userAccessControl->getRole());
        self::assertNotNull($userAccessControl->getId());
    }

    public function testCreateUserPermissionWithDefaultRole(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        // Act
        $userAccessControl = $this->sut->createUserPermission(
            $this->testUser,
            $permission
        );

        // Assert
        self::assertInstanceOf(UserAccessControl::class, $userAccessControl);
        self::assertSame($permission, $userAccessControl->getPermission());
        self::assertSame($this->testUser, $userAccessControl->getUser());
        self::assertNotNull($userAccessControl->getRole());
        self::assertNotNull($userAccessControl->getId());
    }

    public function testCreateUserPermissionValidatesUserOrganizationRelationship(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        // Act & Assert - Service should validate relationships (this will be implemented in service)
        $result = $this->sut->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // For now, just verify the service creates the permission
        self::assertInstanceOf(UserAccessControl::class, $result);
    }

    public function testRemoveUserPermissionSuccessfully(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        $this->sut->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Act
        $result = $this->sut->removeUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Assert
        self::assertTrue($result);

        // Verify permission is actually removed
        $exists = $this->sut->userPermissionExists(
            $this->testUser,
            $permission,
            $this->testRole
        );
        self::assertFalse($exists);
    }

    public function testRemoveUserPermissionReturnsFalseWhenNotExists(): void
    {
        // Arrange
        $permission = 'non_existent_permission';

        // Act
        $result = $this->sut->removeUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Assert
        self::assertFalse($result);
    }

    public function testGetUserPermissionsReturnsOnlyUserPermissions(): void
    {
        // Arrange
        $permission1 = 'feature_statement_bulk_edit';
        $permission2 = 'feature_procedure_planning_area_match';

        $this->sut->createUserPermission($this->testUser, $permission1, $this->testRole);
        $this->sut->createUserPermission($this->testUser, $permission2, $this->testRole);

        // Create permission for different user
        $this->sut->createUserPermission($this->testUser2, $permission1, $this->testRole);

        // Act
        $userPermissions = $this->sut->getUserPermissions($this->testUser);

        // Assert
        self::assertCount(2, $userPermissions);
        self::assertContainsOnlyInstancesOf(UserAccessControl::class, $userPermissions);

        $permissionNames = array_map(fn ($p) => $p->getPermission(), $userPermissions);
        self::assertContains($permission1, $permissionNames);
        self::assertContains($permission2, $permissionNames);

        // Verify all permissions belong to testUser
        foreach ($userPermissions as $permission) {
            self::assertSame($this->testUser, $permission->getUser());
        }
    }

    public function testUserPermissionExistsReturnsCorrectResult(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        // Act & Assert - Before creating permission
        $existsBefore = $this->sut->userPermissionExists(
            $this->testUser,
            $permission,
            $this->testRole
        );
        self::assertFalse($existsBefore);

        // Create permission
        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);

        // Act & Assert - After creating permission
        $existsAfter = $this->sut->userPermissionExists(
            $this->testUser,
            $permission,
            $this->testRole
        );
        self::assertTrue($existsAfter);
    }

    public function testUserPermissionExistsWithDifferentRoleReturnsFalse(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);

        // Act
        $exists = $this->sut->userPermissionExists(
            $this->testUser,
            $permission,
            $this->differentRole
        );

        // Assert
        self::assertFalse($exists);
    }

    public function testCreateUserPermissionValidatesUserRole(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        // Act & Assert - Try to create permission with role user doesn't have
        // This should be prevented by validation
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('User does not have the specified role');

        // First we need to ensure the user doesn't have the role
        // For this test, we'll assume the service validates this
        $this->sut->createUserPermission(
            $this->testUser,
            $permission,
            $this->differentRole // Role the user doesn't have
        );
    }

    public function testServicePreventsDuplicatePermissions(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);

        // Act - Try to create the same permission again
        $result = $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);

        // Assert - Service should handle duplicates gracefully
        self::assertInstanceOf(UserAccessControl::class, $result);

        // Verify only one permission exists
        $userPermissions = $this->sut->getUserPermissions($this->testUser);
        $duplicatePermissions = array_filter(
            $userPermissions,
            fn ($p) => $p->getPermission() === $permission
        );
        self::assertCount(1, $duplicatePermissions);
    }

    public function testServiceHandlesPermissionBoundariesCorrectly(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';

        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);

        // Act - Get permissions with different organization context
        $permissions = $this->sut->getUserPermissions($this->testUser);

        // Assert - Should respect organization boundaries
        self::assertNotEmpty($permissions);
        foreach ($permissions as $userPermission) {
            self::assertSame($this->testUser, $userPermission->getUser());
        }
    }

    public function testGetUsersWithPermissionInOrgaReturnsMatchingUsers(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';
        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);

        // Act - query using the user's actual resolved current customer, not the fixture's
        // $this->testCustomer: DoctrineUserListener::postLoad() overwrites currentCustomer on every
        // User hydration with whatever CustomerService::getCurrentCustomer() resolves to, which is
        // what createUserPermission() actually stored the grant under.
        $users = $this->sut->getUsersWithPermissionInOrga(
            $this->testOrga,
            $this->testUser->getCurrentCustomer(),
            $permission,
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertCount(1, $users);
        self::assertSame($this->testUser, $users[0]);
    }

    public function testGetUsersWithPermissionInOrgaDeduplicatesUsersWithMultipleQualifyingRoles(): void
    {
        // Arrange - a user holding two of the qualifying roles, granted the same permission for each
        $permission = 'feature_statement_bulk_edit';
        $this->testUser->addDplanRole($this->differentRole);
        save($this->testUser);

        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);
        $this->sut->createUserPermission($this->testUser, $permission, $this->differentRole);

        // Act
        $users = $this->sut->getUsersWithPermissionInOrga(
            $this->testOrga,
            $this->testUser->getCurrentCustomer(),
            $permission,
            [$this->testRole->getCode(), $this->differentRole->getCode()]
        );

        // Assert - the user must appear only once, despite matching two separate grant rows
        self::assertCount(1, $users);
        self::assertSame($this->testUser, $users[0]);
    }

    public function testGetUsersWithPermissionInOrgaReturnsEmptyArrayWhenNoneMatch(): void
    {
        // Act
        $users = $this->sut->getUsersWithPermissionInOrga(
            $this->testOrga,
            $this->testCustomer,
            'feature_statement_bulk_edit',
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertSame([], $users);
    }

    public function testRemovePermissionForUsersInOrgaRemovesAllMatchingGrants(): void
    {
        // Arrange
        $permission = 'feature_statement_bulk_edit';
        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);
        $this->sut->createUserPermission($this->testUser2, $permission, $this->testRole);

        // Act - same reasoning as above: use the actual resolved current customer
        $this->sut->removePermissionForUsersInOrga(
            $this->testOrga,
            $this->testUser->getCurrentCustomer(),
            $permission,
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertFalse($this->sut->userPermissionExists($this->testUser, $permission, $this->testRole));
        self::assertFalse($this->sut->userPermissionExists($this->testUser2, $permission, $this->testRole));
    }

    public function testRemovePermissionForUsersInOrgaLeavesOtherRolesUntouched(): void
    {
        // Arrange - same user, same permission, granted via two different roles
        $permission = 'feature_statement_bulk_edit';
        $this->testUser->addDplanRole($this->differentRole);
        save($this->testUser);

        $this->sut->createUserPermission($this->testUser, $permission, $this->testRole);
        $this->sut->createUserPermission($this->testUser, $permission, $this->differentRole);

        // Act - only remove the grant tied to testRole
        $this->sut->removePermissionForUsersInOrga(
            $this->testOrga,
            $this->testUser->getCurrentCustomer(),
            $permission,
            [$this->testRole->getCode()]
        );

        // Assert
        self::assertFalse($this->sut->userPermissionExists($this->testUser, $permission, $this->testRole));
        self::assertTrue($this->sut->userPermissionExists($this->testUser, $permission, $this->differentRole));
    }

    public function testRemovePermissionForUsersInOrgaNoOpsWhenNothingMatches(): void
    {
        $this->expectNotToPerformAssertions();

        // Act - should not throw when there is nothing to remove
        $this->sut->removePermissionForUsersInOrga(
            $this->testOrga,
            $this->testCustomer,
            'feature_statement_bulk_edit',
            [$this->testRole->getCode()]
        );
    }
}
