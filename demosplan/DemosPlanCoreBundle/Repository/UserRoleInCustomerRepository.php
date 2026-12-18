<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Repository;

use DemosEurope\DemosplanAddon\Logic\ApiRequest\FluentRepository;
use demosplan\DemosPlanCoreBundle\Entity\User\UserRoleInCustomer;

/**
 * @template-extends FluentRepository<UserRoleInCustomer>
 */
class UserRoleInCustomerRepository extends FluentRepository
{
    /**
     * Delete all existing user roles for this customer.
     *
     * @param string $userId
     * @param string $customerId
     *
     * @return UserRoleInCustomer|null
     */
    public function clearUserRoles($userId, $customerId)
    {
        return $this->getEntityManager()->createQueryBuilder()
                ->delete(UserRoleInCustomer::class, 'relation')
                ->where('relation.user = :userId')
                ->setParameter('userId', $userId)
                ->andWhere('relation.customer = :customerId')
                ->setParameter('customerId', $customerId)
                ->getQuery()
                ->execute();
    }

    /**
     * Whether the user holds at least one role in a customer other than the given one.
     *
     * Queries the database on purpose: it must not initialize the roles of a loaded user, as
     * {@link self::clearUserRoles()} deletes them without updating an already initialized collection.
     */
    public function hasRolesInOtherCustomers(string $userId, string $customerId): bool
    {
        $numberOfRoles = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(relation.id)')
            ->from(UserRoleInCustomer::class, 'relation')
            ->where('relation.user = :userId')
            ->andWhere('relation.customer != :customerId')
            ->setParameter('userId', $userId)
            ->setParameter('customerId', $customerId)
            ->getQuery()
            ->getSingleScalarResult();

        return 0 < (int) $numberOfRoles;
    }
}
