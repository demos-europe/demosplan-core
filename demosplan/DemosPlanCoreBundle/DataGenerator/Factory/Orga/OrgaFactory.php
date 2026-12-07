<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\SlugFactory;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Orga>
 */
final class OrgaFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    protected function defaults(): array
    {
        $slug = SlugFactory::createOne();

        return [
            'createdDate'    => self::faker()->dateTime(),
            'addSlug'        => $slug,
            'currentSlug'    => $slug,
            'dataProtection' => self::faker()->text(65535),
            'deleted'        => self::faker()->boolean(),
            'imprint'        => self::faker()->text(65535),
            'modifiedDate'   => self::faker()->dateTime(),
            'showlist'       => self::faker()->boolean(),
            'showname'       => self::faker()->boolean(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this;
    }

    public static function class(): string
    {
        return Orga::class;
    }
}
