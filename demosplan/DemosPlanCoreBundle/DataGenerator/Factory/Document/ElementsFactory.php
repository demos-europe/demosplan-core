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

use DemosEurope\DemosplanAddon\Contracts\Entities\ElementsInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\Entity\Document\Elements;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Elements>
 */
final class ElementsFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Elements::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'procedure'  => ProcedureFactory::new(),
            'category'   => self::faker()->randomElement(ElementsInterface::ELEMENT_CATEGORIES),
            'deleted'    => false,
            'enabled'    => self::faker()->boolean(),
            'file'       => self::faker()->text(256),
            'icon'       => 'fa-picture-o',
            'iconTitle'  => 'weitere Information',
            'order'      => self::faker()->numberBetween([0], [999]),
            'pId'        => '', // deprecated procedureId-field without actual relation to a procedure! (not worth to be covered by tests)
            'text'       => self::faker()->text(65535),
            'title'      => self::faker()->randomElement(ElementsInterface::ELEMENT_TITLES),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(Elements $elements): void {})
        ;
    }
}
