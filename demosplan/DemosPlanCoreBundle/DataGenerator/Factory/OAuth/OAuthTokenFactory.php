<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\OAuth;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User\UserFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\OAuthToken;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<OAuthToken>
 */
final class OAuthTokenFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return OAuthToken::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'user'     => UserFactory::new(),
            'provider' => 'keycloak_ozg',
        ];
    }
}
