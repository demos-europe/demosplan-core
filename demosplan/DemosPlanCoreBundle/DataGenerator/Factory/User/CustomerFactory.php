<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\User;

use demosplan\DemosPlanCoreBundle\Entity\User\Customer;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Customer>
 */
final class CustomerFactory extends PersistentObjectFactory
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     */
    protected function defaults(): array
    {
        return [
            'accessibilityExplanation'            => self::faker()->text(),
            'baseLayerLayers'                     => self::faker()->text(4096),
            'baseLayerUrl'                        => self::faker()->text(4096),
            'dataProtection'                      => self::faker()->text(65535),
            'imprint'                             => self::faker()->text(65535),
            'mapAttribution'                      => self::faker()->text(4096),
            'name'                                => self::faker()->text(50),
            'overviewDescriptionInSimpleLanguage' => self::faker()->text(),
            'signLanguageOverviewDescription'     => self::faker()->text(),
            'subdomain'                           => self::faker()->text(50),
            'termsOfUse'                          => self::faker()->text(65535),
            'xplanning'                           => self::faker()->text(65535),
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
        return Customer::class;
    }
}
