<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement;

use DemosEurope\DemosplanAddon\Contracts\Entities\StatementInterface;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedurePhaseDefinitionFactory;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

use function Zenstruck\Foundry\Persistence\refresh;

/**
 * @extends PersistentObjectFactory<Statement>
 */
class StatementFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return Statement::class;
    }

    protected function defaults(): array|callable
    {
        return [
            'anonymous'           => false,
            'clusterStatement'    => false,
            'countyNotified'      => false,
            'created'             => self::faker()->dateTime(),
            'deleted'             => false,
            'deletedDate'         => self::faker()->dateTime(),
            'externId'            => self::faker()->numberBetween(1, 9999),
            'feedback'            => self::faker()->text(10),
            'file'                => self::faker()->text(255),
            'manual'              => false,
            'memo'                => self::faker()->text(65535),
            'modified'            => self::faker()->dateTime(),
            'negativeStatement'   => false,
            'numberOfAnonymVotes' => self::faker()->randomNumber(),
            'phaseDefinition'     => ProcedurePhaseDefinitionFactory::new([
                'audience'        => 'internal',
                'permissionSet'   => 'write',
                'orderInAudience' => 1,
            ]),
            'planningDocument'    => self::faker()->text(4096),
            'polygon'             => self::faker()->text(65535),
            'priority'            => self::faker()->text(10),
            'procedure'           => ProcedureFactory::new(),
            'publicStatement'     => self::faker()->text(20),
            'publicUseName'       => false,
            'publicVerified'      => StatementInterface::PUBLICATION_PENDING,
            'reasonParagraph'     => self::faker()->text(65535),
            'recommendation'      => self::faker()->text(65535),
            'replied'             => false,
            //            'segmentationPiRetries' => self::faker()->numberBetween(1, 15),
            'send'               => self::faker()->dateTime(),
            'sentAssessment'     => false,
            'sentAssessmentDate' => self::faker()->dateTime(),
            'status'             => 'fragment.status.verified',
            'submit'             => self::faker()->dateTime(),
            'submitType'         => 'system',
            'text'               => self::faker()->text(65535),
            'title'              => self::faker()->text(4096),
            'toSendPerMail'      => false,
        ];
    }

    protected function initialize(): static
    {
        return $this->afterPersist(static function (Statement $statement): void {
            // reload once so the postLoad listeners inject their services, as for entities read from the database
            refresh($statement);
        });
    }

    public function withProcedure(ProcedureFactory $procedure): self
    {
        return $this->with(['procedure' => $procedure]);
    }
}
