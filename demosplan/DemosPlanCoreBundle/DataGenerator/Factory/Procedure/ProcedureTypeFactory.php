<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFormDefinitionFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureBehaviorDefinition;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureType;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureUiDefinition;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\StatementFormDefinition;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<ProcedureType>
 */
final class ProcedureTypeFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return ProcedureType::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'name'                        => self::faker()->words(2, true),
            'description'                 => self::faker()->sentence(),
            'statementFormDefinition'     => StatementFormDefinitionFactory::new(),
            'procedureBehaviorDefinition' => new ProcedureBehaviorDefinition(),
            'procedureUiDefinition'       => new ProcedureUiDefinition(),
        ];
    }

    public function withStatementFormDefinition(StatementFormDefinition $formDefinition): self
    {
        return $this->with(['statementFormDefinition' => $formDefinition]);
    }
}
