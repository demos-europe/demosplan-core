<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi\Statement;

use demosplan\DemosPlanCoreBundle\Api\Statement\AccessChecker;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use Doctrine\Common\Collections\ArrayCollection;
use Tests\Base\FunctionalTestCase;

class AccessCheckerTest extends FunctionalTestCase
{
    private const AVAILABILITY_PERMISSIONS = [
        'area_admin_assessmenttable',
        'feature_json_api_statement',
        'area_admin_consultations',
        'area_search_submitter_in_procedures',
    ];

    /**
     * @var AccessChecker|null
     */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = self::getContainer()->get(AccessChecker::class);
    }

    public function testIsAvailableWithAssessmentPermission(): void
    {
        $this->loginTestUser();
        $this->disablePermissions(self::AVAILABILITY_PERMISSIONS);
        $this->enablePermissions(['feature_json_api_statement']);

        self::assertTrue($this->sut->isAvailable());
    }

    public function testIsAvailableWithSubmitterSearchPermission(): void
    {
        $this->loginTestUser();
        $this->disablePermissions(self::AVAILABILITY_PERMISSIONS);
        $this->enablePermissions(['area_search_submitter_in_procedures']);

        self::assertTrue($this->sut->isAvailable());
    }

    public function testIsNotAvailableWithoutPermission(): void
    {
        $this->loginTestUser();
        $this->disablePermissions(self::AVAILABILITY_PERMISSIONS);

        self::assertFalse($this->sut->isAvailable());
    }

    public function testNoProcedureAllowedWithoutCurrentProcedure(): void
    {
        $this->loginTestUser();
        $statement = StatementFactory::createOne(['procedure' => $this->createProcedure()])->_real();

        self::assertSame([], $this->sut->getAllowedProcedureIds());
        self::assertFalse($this->sut->canAccessStatement($statement));
    }

    public function testCurrentProcedureIsAllowed(): void
    {
        $this->loginTestUser();
        $procedure = $this->createProcedure();
        $this->setCurrentProcedure($procedure);
        $statement = StatementFactory::createOne(['procedure' => $procedure])->_real();

        self::assertSame([$procedure->getId()], $this->sut->getAllowedProcedureIds());
        self::assertTrue($this->sut->canAccessStatement($statement));
    }

    public function testStatementOfOtherProcedureIsNotAccessible(): void
    {
        $this->loginTestUser();
        $this->setCurrentProcedure($this->createProcedure());
        $foreignStatement = StatementFactory::createOne(['procedure' => $this->createProcedure()])->_real();

        self::assertFalse($this->sut->canAccessStatement($foreignStatement));
    }

    /**
     * Being listed in allowedSegmentAccessProcedures must not widen access if the user does not
     * own the listed procedure.
     */
    public function testAllowedSegmentAccessProcedureNotOwnedByUserIsExcluded(): void
    {
        $this->loginTestUser();
        $notOwned = $this->createProcedure();
        $current = $this->createProcedureAllowingSegmentAccessTo($notOwned);
        $this->setCurrentProcedure($current);
        $statementOfNotOwned = StatementFactory::createOne(['procedure' => $notOwned])->_real();

        self::assertSame([$current->getId()], $this->sut->getAllowedProcedureIds());
        self::assertFalse($this->sut->canAccessStatement($statementOfNotOwned));
    }

    public function testAllowedSegmentAccessProcedureOwnedByUserIsIncluded(): void
    {
        $user = $this->loginTestUser();
        $owned = ProcedureFactory::new()->withDefaultSettings()->create(['orga' => $user->getOrga()])->_real();
        $current = $this->createProcedureAllowingSegmentAccessTo($owned);
        $this->setCurrentProcedure($current);
        $statementOfOwned = StatementFactory::createOne(['procedure' => $owned])->_real();

        self::assertEqualsCanonicalizing([$current->getId(), $owned->getId()], $this->sut->getAllowedProcedureIds());
        self::assertTrue($this->sut->canAccessStatement($statementOfOwned));
    }

    private function createProcedure(): Procedure
    {
        return ProcedureFactory::new()->withDefaultSettings()->create()->_real();
    }

    private function createProcedureAllowingSegmentAccessTo(Procedure $allowedProcedure): Procedure
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $procedure->_real()->getSettings()->setAllowedSegmentAccessProcedures(new ArrayCollection([$allowedProcedure]));
        $procedure->_save();

        return $procedure->_real();
    }

    private function setCurrentProcedure(Procedure $procedure): void
    {
        self::getContainer()->get(CurrentProcedureService::class)->setProcedure($procedure);
    }
}
