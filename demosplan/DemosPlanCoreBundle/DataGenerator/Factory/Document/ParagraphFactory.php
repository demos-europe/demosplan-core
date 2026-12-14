<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Document;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\Entity\Document\Paragraph;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Paragraph>
 */
final class ParagraphFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Paragraph::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'category'   => self::faker()->text(36),
            'createDate' => self::faker()->dateTime(),
            'deleteDate' => self::faker()->dateTime(),
            'deleted'    => self::faker()->boolean(),
            'element'    => ElementsFactory::new(),
            'lockReason' => self::faker()->text(300),
            'modifyDate' => self::faker()->dateTime(),
            'order'      => self::faker()->randomNumber(),
            'procedure'  => ProcedureFactory::new(),
            'text'       => self::faker()->text(16777215),
            'title'      => self::faker()->text(65535),
            'visible'    => self::faker()->randomNumber(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Paragraph $paragraph): void {})
        ;
    }
}
