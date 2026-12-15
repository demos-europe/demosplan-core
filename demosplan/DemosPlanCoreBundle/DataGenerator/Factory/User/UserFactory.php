<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User;

use demosplan\DemosPlanCoreBundle\Entity\User\User;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function Zenstruck\Foundry\Persistence\refresh;

/**
 * @extends PersistentObjectFactory<User>
 */
final class UserFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return User::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     */
    protected function defaults(): array|callable
    {
        return [
            'authCodeEmailEnabled'       => false,
            'createdDate'                => self::faker()->dateTime(),
            'deleted'                    => false,
            'modifiedDate'               => self::faker()->dateTime(),
            'providedByIdentityProvider' => self::faker()->boolean(),
            'totpEnabled'                => false,
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this->afterInstantiate(function (User $user): void {
            // Set default flag values that match expected behavior for new users
            $user->setNewUser(true);
            $user->setProfileCompleted(false);
            $user->setAccessConfirmed(false);
            $user->setNewsletter(false);
            $user->setForumNotification(false);
            $user->setAssignedTaskNotification(false);

            // For new users, modifiedDate should equal createdDate to indicate no activity
            $user->setModifiedDate($user->getCreatedDate());
        })->afterPersist(static function (User $user): void {
            // reload once so the postLoad listener sets the transient current customer and allowed roles
            refresh($user);
        });
    }
}
