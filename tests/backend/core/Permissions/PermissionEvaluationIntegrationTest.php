<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Permissions;

use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\CustomerFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\Customer;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use demosplan\DemosPlanCoreBundle\Entity\User\OrgaType;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use demosplan\DemosPlanCoreBundle\Logic\Permission\UserAccessControlService;
use demosplan\DemosPlanCoreBundle\Logic\User\RoleHandler;
use demosplan\DemosPlanCoreBundle\Permissions\Permissions;
use Tests\Base\FunctionalTestCase;

class PermissionEvaluationIntegrationTest extends FunctionalTestCase
{
    private ?User $testUser;
    private ?Orga $testOrga;
    private ?Customer $testCustomer;
    private ?Role $testRole;
    private ?RoleHandler $roleHandler;
    private ?UserAccessControlService $userAccessControlService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->roleHandler = $this->getContainer()->get(RoleHandler::class);
        $this->userAccessControlService = $this->getContainer()->get(UserAccessControlService::class);
        // permissions will be accessed through currentUserService after login

        // Use PUBLIC_AGENCY_WORKER role which has limited permissions by default
        $roles = $this->roleHandler->getUserRolesByCodes([RoleInterface::PUBLIC_AGENCY_WORKER]);
        $this->testRole = $roles[0];

        $this->testCustomer = CustomerFactory::createOne();
        $this->testOrga = OrgaFactory::createOne();

        $this->testUser = UserFactory::createOne();

        // Set up bidirectional relationship
        $this->testUser->setOrga($this->testOrga);
        $this->testOrga->addUser($this->testUser);

        // Roles are stored per customer, so set the customer before adding the role
        $this->testUser->setCurrentCustomer($this->testCustomer);
        $this->testUser->addDplanRole($this->testRole);

        // Persist the user changes
        $this->getEntityManager()->persist($this->testUser);
        $this->getEntityManager()->flush();

        // Create OrgaType and establish customer relationship
        $orgaType = new OrgaType();
        $orgaType->setName(OrgaType::MUNICIPALITY);
        $orgaType->setLabel('Test Municipality Label');
        $this->getEntityManager()->persist($orgaType);
        $this->getEntityManager()->flush();

        // Use the addCustomerAndOrgaType method to establish the relationship properly
        $this->testOrga->addCustomerAndOrgaType($this->testCustomer, $orgaType);

        // Persist orga and user changes
        $this->getEntityManager()->persist($this->testUser);
        $this->getEntityManager()->persist($this->testOrga);
        $this->getEntityManager()->flush();
    }

    /**
     * Helper method to ensure permissions are initialized in test environment.
     */
    private function ensurePermissionsInitialized(User $user): void
    {
        $permissions = $this->currentUserService->getPermissions();
        // Always reinitialize permissions to pick up any changes
        $permissions->initPermissions($user);
    }

    public function testUserWithoutSpecificPermissionCannotAccessRestrictedFeature(): void
    {
        // Arrange
        $permission = 'area_manage_orgadata'; // This should be restricted for PUBLIC_AGENCY_WORKER

        // Log in the user to enable permission checking
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);

        // Act & Assert - User should not have this permission by default
        $result = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertFalse($result, 'User should not have permission by default');
    }

    public function testUserWithSpecificPermissionCanAccessRestrictedFeature(): void
    {
        // Arrange
        $permission = 'area_manage_orgadata'; // Admin-only permission that actually exists in the system

        // Grant user-specific permission
        $this->userAccessControlService->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Debug - verify the user-specific permission was created
        $userPermissions = $this->userAccessControlService->getUserPermissions($this->testUser);
        self::assertCount(1, $userPermissions, 'Should have 1 user-specific permission');
        self::assertSame($permission, $userPermissions[0]->getPermission(), 'Permission should match');

        // Log in the user to enable permission checking
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);

        // Act & Assert - User should now have this admin permission through user-specific permission
        $result = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertTrue($result, 'User should have permission after granting user-specific access');
    }

    public function testUserSpecificPermissionOverridesRoleBasedDenial(): void
    {
        // Arrange
        $permission = 'area_manage_orgadata'; // Admin-only permission

        // First verify the user doesn't have this permission normally
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);
        $initialResult = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertFalse($initialResult, 'User should not have admin permission initially');

        // Grant user-specific permission
        $userPermission = $this->userAccessControlService->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Debug: Verify the permission was created correctly
        self::assertNotNull($userPermission, 'User permission should be created');
        self::assertSame($permission, $userPermission->getPermission());
        self::assertSame($this->testUser, $userPermission->getUser());

        // Debug: Check if service can find the permission
        $foundPermissions = $this->userAccessControlService->getUserPermissions($this->testUser);
        self::assertCount(1, $foundPermissions, 'Should find exactly one user permission');

        // Debug: Check user relationships
        self::assertNotNull($this->testUser->getOrga(), 'User should have organization');
        self::assertNotNull($this->testUser->getCurrentCustomer(), 'User should have current customer');

        // Debug: Check if the permission exists in the permission system at all
        $permissions = $this->currentUserService->getPermissions();
        $allPermissions = $permissions->getPermissions();
        self::assertArrayHasKey($permission, $allPermissions, 'Permission should exist in permission system');
        self::assertFalse($allPermissions[$permission]->isEnabled(), 'Permission should be disabled initially');

        // Reinitialize permissions to pick up changes
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);

        // Debug: Check if permission is enabled after reinitialization
        $permissionsAfter = $this->currentUserService->getPermissions();
        $allPermissionsAfter = $permissionsAfter->getPermissions();
        $isEnabledAfter = $allPermissionsAfter[$permission]->isEnabled();
        self::assertTrue($isEnabledAfter, 'Permission should be enabled after reinitialization');

        // Act & Assert - User should now have this admin permission
        $result = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertTrue($result, 'User-specific permission should override role-based denial');
    }

    public function testRemovedUserSpecificPermissionRevokesAccess(): void
    {
        // Arrange
        $permission = 'area_manage_orgadata';

        // Grant user-specific permission
        $this->userAccessControlService->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Verify permission is granted
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);
        $grantedResult = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertTrue($grantedResult, 'Permission should be granted initially');

        // Remove user-specific permission
        $this->userAccessControlService->removeUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Reinitialize permissions
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);

        // Act & Assert - User should no longer have this permission
        $result = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertFalse($result, 'Permission should be revoked after removing user-specific access');
    }

    public function testUserSpecificPermissionsDoNotAffectOtherUsers(): void
    {
        // Arrange
        $permission = 'area_manage_orgadata';

        // Create a separate orga and customer for the other user to ensure complete isolation
        $otherCustomer = CustomerFactory::createOne();
        $otherOrga = OrgaFactory::createOne();
        $otherUser = UserFactory::createOne();

        // Set up separate bidirectional relationship for otherUser with their own orga
        $otherUser->setOrga($otherOrga);
        $otherOrga->addUser($otherUser);
        $otherUser->addDplanRole($this->testRole);

        // Create separate OrgaType and establish customer relationship for other user
        $otherOrgaType = new OrgaType();
        $otherOrgaType->setName(OrgaType::MUNICIPALITY);
        $otherOrgaType->setLabel('Other Municipality Label');
        $this->getEntityManager()->persist($otherOrgaType);
        $this->getEntityManager()->flush();

        // Use the addCustomerAndOrgaType method to establish the relationship properly
        $otherOrga->addCustomerAndOrgaType($otherCustomer, $otherOrgaType);

        // Set the current customer for the other user
        $otherUser->setCurrentCustomer($otherCustomer);

        // Persist all changes
        $this->getEntityManager()->persist($otherUser);
        $this->getEntityManager()->persist($otherOrga);
        $this->getEntityManager()->flush();

        // Verify both users don't have the permission initially
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);
        $initialTestUserResult = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertFalse($initialTestUserResult, 'Test user should not have permission initially');

        $this->logIn($otherUser);
        $this->ensurePermissionsInitialized($otherUser);
        $initialOtherUserResult = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertFalse($initialOtherUserResult, 'Other user should not have permission initially');

        // Grant permission to testUser only
        $this->userAccessControlService->createUserPermission(
            $this->testUser,
            $permission,
            $this->testRole
        );

        // Check testUser has permission
        $this->logIn($this->testUser);
        $this->ensurePermissionsInitialized($this->testUser);
        $testUserResult = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertTrue($testUserResult, 'Test user should have the permission');

        // Check otherUser does not have permission
        $this->logIn($otherUser);
        $this->ensurePermissionsInitialized($otherUser);

        // Debug - Check if otherUser has any user-specific permissions
        $otherUserPermissions = $this->userAccessControlService->getUserPermissions($otherUser);
        self::assertEmpty($otherUserPermissions, 'Other user should have no user-specific permissions');

        // Debug - Direct check with service
        $directCheck = $this->userAccessControlService->userPermissionExists(
            $otherUser,
            $permission,
            $this->testRole
        );
        self::assertFalse($directCheck, 'Direct service check should return false for other user');

        // Debug - Check if this permission is granted by default to the role for other user
        $permissionObj = $this->currentUserService->getPermissions()->getPermission($permission);
        if ($permissionObj) {
            self::assertFalse($permissionObj->isEnabled(), 'Permission should not be enabled by default for PUBLIC_AGENCY_WORKER - it was: '.($permissionObj->isEnabled() ? 'enabled' : 'disabled'));
        }

        $otherUserResult = $this->currentUserService->getPermissions()->hasPermission($permission);
        self::assertFalse($otherUserResult, 'Other user should not have the permission');
    }
}
