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

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Routing\RouterInterface;
use Tests\Base\FunctionalTestCase;

/**
 * Users are administrated via the `AdministratableUser` resource, which checks the customer of the user and the
 * assigned roles. The removed routes did neither and must not come back.
 */
class LegacyUserRoutesTest extends FunctionalTestCase
{
    #[DataProvider('getRemovedRoutes')]
    public function testRemovedRouteDoesNotExist(string $routeName): void
    {
        self::assertNull($this->getRouter()->getRouteCollection()->get($routeName));
    }

    #[DataProvider('getKeptRoutes')]
    public function testKeptRouteExists(string $routeName): void
    {
        self::assertNotNull($this->getRouter()->getRouteCollection()->get($routeName));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function getRemovedRoutes(): array
    {
        return [
            'get user'    => ['dplan_api_user_get'],
            'create user' => ['dplan_api_user_create'],
            'update user' => ['dplan_api_user_update'],
            'delete user' => ['dplan_api_user_delete'],
            'add user'    => ['DemosPlan_user_add'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function getKeptRoutes(): array
    {
        return [
            'list users'       => ['dplan_api_users_get'],
            'invite users'     => ['DemosPlan_user_admin'],
            'register citizen' => ['DemosPlan_citizen_register'],
        ];
    }

    private function getRouter(): RouterInterface
    {
        return $this->getContainer()->get(RouterInterface::class);
    }
}
