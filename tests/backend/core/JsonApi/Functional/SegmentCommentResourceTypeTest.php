<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi\Functional;

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureSettingsFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\SegmentFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Workflow\PlaceFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Segment;
use demosplan\DemosPlanCoreBundle\Entity\Statement\SegmentComment;
use demosplan\DemosPlanCoreBundle\Entity\Workflow\Place;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\ResourceTypes\SegmentCommentResourceType;
use Tests\Base\FunctionalTestCase;

class SegmentCommentResourceTypeTest extends FunctionalTestCase
{
    protected ?SegmentCommentResourceType $sut = null;

    private ?Procedure $procedure = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(SegmentCommentResourceType::class);

        $this->loginTestUser();
        $procedure = ProcedureFactory::createOne();
        ProcedureSettingsFactory::createOne(['procedure' => $procedure]);
        /** @var Procedure $realProcedure */
        $realProcedure = $procedure->_real();
        $this->procedure = $realProcedure;
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($this->procedure);
    }

    public function testCommentOnSegmentOfCurrentProcedureIsReadable(): void
    {
        // Arrange
        $comment = $this->createComment($this->procedure);

        // Act
        $comments = $this->sut->reindexEntities([$comment], [], []);

        // Assert
        self::assertSame([$comment], array_values($comments));
    }

    public function testCommentOnSegmentOfOtherProcedureIsNotReadable(): void
    {
        // Arrange
        /** @var Procedure $otherProcedure */
        $otherProcedure = ProcedureFactory::createOne()->_real();
        $comment = $this->createComment($otherProcedure);

        // Act
        $comments = $this->sut->reindexEntities([$comment], [], []);

        // Assert
        self::assertSame([], $comments);
    }

    private function createComment(Procedure $procedure): SegmentComment
    {
        /** @var Place $place */
        $place = PlaceFactory::createOne(['procedure' => $procedure])->_real();
        /** @var Segment $segment */
        $segment = SegmentFactory::createOne([
            'procedure'                => $procedure,
            'parentStatementOfSegment' => StatementFactory::createOne(['procedure' => $procedure])->_real(),
            'place'                    => $place,
        ])->_real();

        $comment = new SegmentComment($segment, $this->getUserReference(LoadUserData::TEST_USER_PLANNER_AND_PUBLIC_INTEREST_BODY), $place, 'comment');
        $this->getEntityManager()->persist($comment);
        $this->getEntityManager()->flush();

        return $comment;
    }
}
