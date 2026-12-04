<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Permission;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\Permission\UserAccessControl;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<UserAccessControl>
 */
final class UserAccessControlFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return UserAccessControl::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     */
    protected function defaults(): array|callable
    {
        return [
            'user'         => UserFactory::new(),
            'organisation' => fn (array $attributes) => $attributes['user']->getOrganisation(),
            'customer'     => fn (array $attributes) => $attributes['organisation']->getMainCustomer(),
            'role'         => fn (array $attributes) => $attributes['user']->getDplanRoles()->first(),
            'permission'   => self::faker()->randomElement([
                'feature_statement_bulk_edit',
                'feature_procedure_planning_area_match',
                'area_admin_assessmenttable',
                'area_admin_procedures',
                'area_admin_statement_list',
            ]),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this;
    }

    public function withPermission(string $permission): self
    {
        return $this->with(['permission' => $permission]);
    }

    public function forUser($user): self
    {
        return $this->with([
            'user'         => $user,
            'organisation' => fn () => $user->getOrganisation(),
            'customer'     => fn () => $user->getOrganisation()->getCustomer(),
        ]);
    }

    public function withRole($role): self
    {
        return $this->with(['role' => $role]);
    }
}
