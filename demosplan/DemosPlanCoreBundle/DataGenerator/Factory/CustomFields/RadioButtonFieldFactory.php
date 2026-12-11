<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\CustomFields;

use demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField;
use Zenstruck\Foundry\ObjectFactory;

/**
 * @extends ObjectFactory<RadioButtonField>
 *
 * @method        RadioButtonField                                              create(array|callable $attributes = [])
 * @method static RadioButtonField                                              createOne(array $attributes = [])
 * @method static RadioButtonField                                              find(object|array|mixed $criteria)
 * @method static RadioButtonField                                              findOrCreate(array $attributes)
 * @method static RadioButtonField                                              first(string $sortedField = 'id')
 * @method static RadioButtonField                                              last(string $sortedField = 'id')
 * @method static RadioButtonField                                              random(array $attributes = [])
 * @method static RadioButtonField                                              randomOrCreate(array $attributes = [])
 * @method static RadioButtonField                                              repository()
 * @method static \demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField[] all()
 * @method static \demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField[] createMany(int $number, array|callable $attributes = [])
 * @method static \demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField[] createSequence(iterable|callable $sequence)
 * @method static \demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField[] findBy(array $attributes)
 * @method static \demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField[] randomRange(int $min, int $max, array $attributes = [])
 * @method static \demosplan\DemosPlanCoreBundle\CustomField\RadioButtonField[] randomSet(int $number, array $attributes = [])
 */
final class RadioButtonFieldFactory extends ObjectFactory
{
    public static function class(): string
    {
        return RadioButtonField::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'name'              => 'Color',
            'description'       => 'Select a Color',
            'fieldType'         => 'singleSelect',
            'options'           => self::faker()->rgbColorAsArray(),
            // ['blue', 'red', 'green', 'yellow', 'black', 'white', 'purple', 'orange'],
        ];
    }
}
