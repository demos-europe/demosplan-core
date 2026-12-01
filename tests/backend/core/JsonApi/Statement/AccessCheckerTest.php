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
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\SegmentFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\StatementAttachmentFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Repository\StatementRepository;
use demosplan\DemosPlanCoreBundle\ResourceTypes\SourceStatementAttachmentResourceType;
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
        $statement = $this->createStatement($this->createProcedure());

        self::assertSame([], $this->sut->getAllowedProcedureIds());
        self::assertFalse($this->sut->canAccessStatement($statement->getId()));
    }

    public function testCurrentProcedureIsAllowed(): void
    {
        $this->loginTestUser();
        $procedure = $this->createProcedure();
        $this->setCurrentProcedure($procedure);
        $statement = $this->createStatement($procedure);

        self::assertSame([$procedure->getId()], $this->sut->getAllowedProcedureIds());
        self::assertTrue($this->sut->canAccessStatement($statement->getId()));
    }

    public function testStatementOfOtherProcedureIsNotAccessible(): void
    {
        $this->loginTestUser();
        $this->setCurrentProcedure($this->createProcedure());
        $foreignStatement = $this->createStatement($this->createProcedure());

        self::assertFalse($this->sut->canAccessStatement($foreignStatement->getId()));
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
        $statementOfNotOwned = $this->createStatement($notOwned);

        self::assertSame([$current->getId()], $this->sut->getAllowedProcedureIds());
        self::assertFalse($this->sut->canAccessStatement($statementOfNotOwned->getId()));
    }

    public function testAllowedSegmentAccessProcedureOwnedByUserIsIncluded(): void
    {
        $user = $this->loginTestUser();
        $owned = ProcedureFactory::new()->withDefaultSettings()->create(['orga' => $user->getOrga()])->_real();
        $current = $this->createProcedureAllowingSegmentAccessTo($owned);
        $this->setCurrentProcedure($current);
        $statementOfOwned = $this->createStatement($owned);

        self::assertEqualsCanonicalizing([$current->getId(), $owned->getId()], $this->sut->getAllowedProcedureIds());
        self::assertTrue($this->sut->canAccessStatement($statementOfOwned->getId()));
    }

    public function testStatementsAreNotAccessibleIfDeletedClusterMemberSegmentOrOriginal(): void
    {
        $this->loginTestUser();
        $procedure = $this->createProcedure();
        $this->setCurrentProcedure($procedure);
        $accessible = $this->createStatement($procedure);
        $notAccessible = [
            'deleted'        => $this->createStatement($procedure, ['deleted' => true]),
            'cluster member' => $this->createStatement($procedure, ['headStatement' => $this->createStatement($procedure)]),
            'segment'        => SegmentFactory::createOne([
                'procedure'                => $procedure,
                'parentStatementOfSegment' => $this->createStatement($procedure),
            ])->_real(),
            'original'       => StatementFactory::createOne(['procedure' => $procedure])->_real(),
            'placeholder'    => $this->createStatement($procedure, ['movedStatement' => $this->createStatement($procedure)]),
        ];

        self::assertTrue($this->sut->canAccessStatement($accessible->getId()));
        foreach ($notAccessible as $reason => $statement) {
            self::assertFalse($this->sut->canAccessStatement($statement->getId()), $reason);
        }
    }

    public function testConditionsCanAllowOriginalsAndPlaceholders(): void
    {
        $this->loginTestUser();
        $procedure = $this->createProcedure();
        $this->setCurrentProcedure($procedure);
        $original = StatementFactory::createOne(['procedure' => $procedure])->_real();
        $placeholder = $this->createStatement($procedure, ['movedStatement' => $this->createStatement($procedure)]);
        $repository = self::getContainer()->get(StatementRepository::class);

        $withoutOriginals = $repository->getEntities($this->sut->getAccessConditions(), []);
        $withOriginals = $repository->getEntities($this->sut->getAccessConditions([], true, true), []);

        self::assertNotContains($original->getId(), $this->ids($withoutOriginals));
        self::assertNotContains($placeholder->getId(), $this->ids($withoutOriginals));
        self::assertContains($original->getId(), $this->ids($withOriginals));
        self::assertContains($placeholder->getId(), $this->ids($withOriginals));
    }

    public function testConditionsSupportPathPrefix(): void
    {
        $this->loginTestUser();
        $procedure = $this->createProcedure();
        $this->setCurrentProcedure($procedure);
        $ownAttachment = StatementAttachmentFactory::createOne(['statement' => $this->createStatement($procedure)])->_real();
        $foreignAttachment = StatementAttachmentFactory::createOne(['statement' => $this->createStatement($this->createProcedure())])->_real();

        // The attachment resource type applies the statement conditions prefixed with `statement`.
        $found = self::getContainer()->get(SourceStatementAttachmentResourceType::class)->getEntities([], []);

        self::assertContains($ownAttachment->getId(), $this->ids($found));
        self::assertNotContains($foreignAttachment->getId(), $this->ids($found));
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function createStatement(Procedure $procedure, array $attributes = []): Statement
    {
        // Regular statements always have an original statement.
        return StatementFactory::createOne(array_merge([
            'procedure' => $procedure,
            'original'  => StatementFactory::createOne(['procedure' => $procedure]),
        ], $attributes))->_real();
    }

    /**
     * @param list<object> $entities
     *
     * @return list<string>
     */
    private function ids(array $entities): array
    {
        return array_map(static fn (object $entity): string => $entity->getId(), $entities);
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
