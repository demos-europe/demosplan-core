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

use DemosEurope\DemosplanAddon\Contracts\Entities\RoleInterface;
use demosplan\DemosPlanCoreBundle\Entity\User\Role;
use demosplan\DemosPlanCoreBundle\Logic\User\RoleService;
use Tests\Base\FunctionalTestCase;

class RoleServiceTest extends FunctionalTestCase
{
    protected ?RoleService $sut = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = $this->getContainer()->get(RoleService::class);
        $this->createMissingSystemRoles();
        $this->loginTestUser();
    }

    public function testGetGivableRolesExcludesSupportRoleWithNonSupportPermission(): void
    {
        $this->enablePermissions(['feature_assign_system_roles_non_support']);

        $roleCodes = $this->getGivableRoleCodes();

        self::assertContains(RoleInterface::CUSTOMER_MASTER_USER, $roleCodes);
        self::assertContains(RoleInterface::CONTENT_EDITOR, $roleCodes);
        self::assertNotContains(RoleInterface::PLATFORM_SUPPORT, $roleCodes);
    }

    public function testGetGivableRolesIncludesSupportRoleWithSystemRolesPermission(): void
    {
        $this->enablePermissions(['feature_assign_system_roles']);

        $roleCodes = $this->getGivableRoleCodes();

        self::assertContains(RoleInterface::CUSTOMER_MASTER_USER, $roleCodes);
        self::assertContains(RoleInterface::PLATFORM_SUPPORT, $roleCodes);
    }

    /**
     * @return list<string>
     */
    private function getGivableRoleCodes(): array
    {
        return array_values(array_map(static fn (Role $role): string => $role->getCode(), $this->sut->getGivableRoles([])));
    }

    /**
     * The test fixtures lack these system roles, but {@link RoleService::getGivableRoles()} expects all of them.
     */
    private function createMissingSystemRoles(): void
    {
        foreach ([RoleInterface::BOARD_MODERATOR, RoleInterface::PROCEDURE_CONTROL_UNIT] as $roleCode) {
            if ([] === $this->sut->getUserRolesByCodes([$roleCode])) {
                $role = new Role();
                $role->setCode($roleCode);
                $role->setGroupCode($roleCode);
                $role->setGroupName($roleCode);
                $this->getEntityManager()->persist($role);
            }
        }
        $this->getEntityManager()->flush();
    }
}
