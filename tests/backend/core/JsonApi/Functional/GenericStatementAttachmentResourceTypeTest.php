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

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadProcedureData;
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\FileFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\File;
use demosplan\DemosPlanCoreBundle\Entity\FileContainer;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Logic\FileService;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\ResourceTypes\GenericStatementAttachmentResourceType;
use EDT\Wrapping\Contracts\AccessException;
use Tests\Base\FunctionalTestCase;

class GenericStatementAttachmentResourceTypeTest extends FunctionalTestCase
{
    protected ?GenericStatementAttachmentResourceType $sut = null;

    private ?Procedure $procedure = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = $this->getContainer()->get(GenericStatementAttachmentResourceType::class);

        $this->loginTestUser(LoadUserData::TEST_USER_PLANNER_AND_PUBLIC_INTEREST_BODY);
        $this->procedure = $this->getProcedureReference(LoadProcedureData::TESTPROCEDURE);
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($this->procedure);
    }

    public function testDeleteRemovesAttachmentOfStatementInCurrentProcedure(): void
    {
        // Arrange
        $attachmentId = $this->createAttachment($this->createStatement($this->procedure));

        // Act
        $this->sut->deleteEntity($attachmentId);

        // Assert
        self::assertNull($this->findAttachment($attachmentId));
    }

    public function testDeleteRejectsAttachmentOfStatementInOtherProcedure(): void
    {
        // Arrange
        /** @var Procedure $otherProcedure */
        $otherProcedure = ProcedureFactory::createOne()->_real();
        $attachmentId = $this->createAttachment($this->createStatement($otherProcedure));

        // Act / Assert
        try {
            $this->sut->deleteEntity($attachmentId);
            self::fail('Expected AccessException');
        } catch (AccessException) {
            self::assertNotNull($this->findAttachment($attachmentId));
        }
    }

    public function testAttachmentReadViaStatementRelationshipIsKept(): void
    {
        // Arrange
        $attachment = $this->findAttachment($this->createAttachment($this->createStatement($this->procedure)));
        self::assertInstanceOf(FileContainer::class, $attachment);

        // Act
        $attachments = $this->sut->reindexEntities([$attachment], [], []);

        // Assert
        self::assertSame([$attachment], array_values($attachments));
    }

    public function testDirectReadIsNotAllowed(): void
    {
        self::assertFalse($this->sut->isGetAllowed());
        self::assertFalse($this->sut->isListAllowed());
    }

    private function createStatement(Procedure $procedure): Statement
    {
        $original = StatementFactory::createOne(['procedure' => $procedure]);
        /** @var Statement $statement */
        $statement = StatementFactory::createOne([
            'procedure' => $procedure,
            'original'  => $original->_real(),
        ])->_real();

        return $statement;
    }

    private function createAttachment(Statement $statement): string
    {
        /** @var File $file */
        $file = FileFactory::createOne(['procedure' => $statement->getProcedure()])->_real();
        $fileContainer = $this->getContainer()->get(FileService::class)
            ->addStatementFileContainer($statement->getId(), $file->getId(), $file->getFileString());
        self::assertInstanceOf(FileContainer::class, $fileContainer);

        return $fileContainer->getId();
    }

    private function findAttachment(string $id): ?FileContainer
    {
        $entityManager = $this->getEntityManager();
        $entityManager->clear();

        return $entityManager->find(FileContainer::class, $id);
    }
}
