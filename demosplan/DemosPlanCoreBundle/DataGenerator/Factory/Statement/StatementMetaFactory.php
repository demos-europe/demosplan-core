<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement;

use demosplan\DemosPlanCoreBundle\Entity\Statement\StatementMeta;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<StatementMeta>
 */
final class StatementMetaFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return StatementMeta::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     */
    protected function defaults(): array|callable
    {
        return [
            'authorFeedback'     => self::faker()->boolean(),
            'authorName'         => self::faker()->text(255),
            'caseWorkerName'     => self::faker()->text(255),
            'houseNumber'        => self::faker()->text(255),
            'orgaCity'           => self::faker()->text(255),
            'orgaDepartmentName' => self::faker()->text(255),
            'orgaEmail'          => self::faker()->text(255),
            'orgaName'           => self::faker()->text(255),
            'orgaPostalCode'     => self::faker()->text(255),
            'orgaStreet'         => self::faker()->text(255),
            'statement'          => StatementFactory::new(),
            'submitName'         => self::faker()->text(255),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this;
    }
}
