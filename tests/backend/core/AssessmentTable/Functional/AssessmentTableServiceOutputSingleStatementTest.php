<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\AssessmentTable\Functional;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Logic\AssessmentTable\AssessmentTableServiceOutput;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use Tests\Base\FunctionalTestCase;

class AssessmentTableServiceOutputSingleStatementTest extends FunctionalTestCase
{
    protected ?AssessmentTableServiceOutput $sut = null;

    private ?Procedure $procedure = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(AssessmentTableServiceOutput::class);

        $user = $this->loginTestUser();
        /** @var Procedure $procedure */
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create(['orga' => $user->getOrga()])->_real();
        $this->procedure = $procedure;
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($procedure);
    }

    public function testUpdateAppliesToRouteStatement(): void
    {
        // Arrange
        $statement = $this->createStatement($this->procedure, 'old memo');

        // Act
        $this->sut->singleStatementHandler($statement->getId(), $this->updateMemo('new memo', $statement->getId()), []);

        // Assert
        self::assertSame('new memo', $this->reload($statement)->getMemo());
    }

    public function testUpdateIgnoresDifferentStatementIdInForm(): void
    {
        // Arrange
        $statement = $this->createStatement($this->procedure, 'old memo');
        /** @var Procedure $otherProcedure */
        $otherProcedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $otherStatement = $this->createStatement($otherProcedure, 'other memo');

        // Act
        $this->sut->singleStatementHandler($statement->getId(), $this->updateMemo('new memo', $otherStatement->getId()), []);

        // Assert
        self::assertSame('other memo', $this->reload($otherStatement)->getMemo());
        self::assertSame('new memo', $this->reload($statement)->getMemo());
    }

    /**
     * @return array{request: array<string, string>}
     */
    private function updateMemo(string $memo, string $formStatementId): array
    {
        return [
            'request' => [
                'action' => 'update',
                'ident'  => $formStatementId,
                'memo'   => $memo,
            ],
        ];
    }

    private function createStatement(Procedure $procedure, string $memo): Statement
    {
        $original = StatementFactory::createOne(['procedure' => $procedure]);
        /** @var Statement $statement */
        $statement = StatementFactory::createOne([
            'procedure' => $procedure,
            'original'  => $original,
            'memo'      => $memo,
        ])->_real();

        return $statement;
    }

    private function reload(Statement $statement): Statement
    {
        $this->getEntityManager()->clear();
        /** @var Statement $reloaded */
        $reloaded = $this->getEntityManager()->find(Statement::class, $statement->getId());

        return $reloaded;
    }
}
