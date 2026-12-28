<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Statement\Functional;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\TagFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\TagTopicFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Tag;
use demosplan\DemosPlanCoreBundle\Entity\Statement\TagTopic;
use demosplan\DemosPlanCoreBundle\Exception\TagImportDescriptionTooLongException;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementHandler;
use Tests\Base\FunctionalTestCase;

/**
 * Tests the optional description column of {@see StatementHandler::importTags()}.
 */
class StatementHandlerTagImportDescriptionTest extends FunctionalTestCase
{
    private const HEADER_WITH_DESCRIPTION = 'Thema;Schlagwortname;Beschreibung;Textbaustein (ja/nein);Textbausteininhalt';
    private const HEADER_WITHOUT_DESCRIPTION = 'Thema;Schlagwortname;Textbaustein (ja/nein);Textbausteininhalt';
    private const TOPIC_TITLE = 'Bestehendes Thema';
    private const EXISTING_TAG_TITLE = 'Bestehendes Schlagwort';
    private const EXISTING_DESCRIPTION = 'Alte Beschreibung';
    private const NEW_DESCRIPTION = 'Neue Beschreibung';
    private const MAX_DESCRIPTION_LENGTH = 1000;
    private const PERMISSION_TAG_DESCRIPTION = 'field_tag_description';

    private ?StatementHandler $sut = null;
    private ?Procedure $procedure = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = self::getContainer()->get(StatementHandler::class);
        $this->procedure = ProcedureFactory::createOne();
        $this->loginTestUser();
        $this->enablePermissions([self::PERMISSION_TAG_DESCRIPTION]);
    }

    public function testNewTagsGetTheDescriptionAndAreCounted(): void
    {
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            self::TOPIC_TITLE.';Mit Beschreibung;'.self::NEW_DESCRIPTION.';nein;',
            self::TOPIC_TITLE.';Ohne Beschreibung;;nein;',
        ]);

        $result = $this->import($csv);

        self::assertSame(['imported' => 2, 'withDescription' => 1], $result);
        self::assertSame(self::NEW_DESCRIPTION, $this->findTag('Mit Beschreibung')?->getDescription());
        self::assertNull($this->findTag('Ohne Beschreibung')?->getDescription());
    }

    public function testFilledCellOverwritesTheDescriptionOfAnExistingTag(): void
    {
        $this->createExistingTag(self::EXISTING_DESCRIPTION);
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            self::TOPIC_TITLE.';'.self::EXISTING_TAG_TITLE.';'.self::NEW_DESCRIPTION.';nein;',
        ]);

        $this->import($csv);

        self::assertSame(self::NEW_DESCRIPTION, $this->findTag(self::EXISTING_TAG_TITLE)?->getDescription());
    }

    public function testEmptyCellKeepsTheDescriptionOfAnExistingTag(): void
    {
        $this->createExistingTag(self::EXISTING_DESCRIPTION);
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            self::TOPIC_TITLE.';'.self::EXISTING_TAG_TITLE.';;nein;',
        ]);

        $result = $this->import($csv);

        self::assertSame(self::EXISTING_DESCRIPTION, $this->findTag(self::EXISTING_TAG_TITLE)?->getDescription());
        self::assertSame(['imported' => 1, 'withDescription' => 0], $result);
    }

    public function testFileWithoutDescriptionColumnKeepsExistingDescriptionsAndImportsNewTags(): void
    {
        $this->createExistingTag(self::EXISTING_DESCRIPTION);
        $csv = $this->csv(self::HEADER_WITHOUT_DESCRIPTION, [
            self::TOPIC_TITLE.';'.self::EXISTING_TAG_TITLE.';nein;',
            self::TOPIC_TITLE.';Neues Schlagwort;nein;',
        ]);

        $result = $this->import($csv);

        self::assertSame(['imported' => 2, 'withDescription' => 0], $result);
        self::assertSame(self::EXISTING_DESCRIPTION, $this->findTag(self::EXISTING_TAG_TITLE)?->getDescription());
        self::assertNull($this->findTag('Neues Schlagwort')?->getDescription());
    }

    public function testTooLongDescriptionAbortsTheWholeImportWithoutWritingAnything(): void
    {
        $this->createExistingTag(self::EXISTING_DESCRIPTION);
        $tooLong = str_repeat('a', self::MAX_DESCRIPTION_LENGTH + 1);
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            'Neues Thema;Gueltiges Schlagwort;'.self::NEW_DESCRIPTION.';nein;',
            self::TOPIC_TITLE.';'.self::EXISTING_TAG_TITLE.';'.$tooLong.';nein;',
        ]);

        try {
            $this->import($csv);
            self::fail('Expected a TagImportDescriptionTooLongException for a description that is too long.');
        } catch (TagImportDescriptionTooLongException $exception) {
            $this->getEntityManager()->clear();

            self::assertSame(
                [['row' => 3, 'tag' => self::EXISTING_TAG_TITLE, 'length' => self::MAX_DESCRIPTION_LENGTH + 1]],
                $exception->getErrors()
            );
            self::assertNull($this->findTag('Gueltiges Schlagwort'));
            self::assertNull($this->findTopic('Neues Thema'));
            self::assertSame(self::EXISTING_DESCRIPTION, $this->findTag(self::EXISTING_TAG_TITLE)?->getDescription());
        }
    }

    public function testDescriptionWithExactlyTheMaximumLengthIsImported(): void
    {
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            self::TOPIC_TITLE.';Genau am Limit;'.str_repeat('a', self::MAX_DESCRIPTION_LENGTH).';nein;',
        ]);

        $result = $this->import($csv);

        self::assertSame(['imported' => 1, 'withDescription' => 1], $result);
    }

    public function testDescriptionsAreIgnoredWithoutThePermission(): void
    {
        $this->disablePermissions([self::PERMISSION_TAG_DESCRIPTION]);
        $this->createExistingTag(self::EXISTING_DESCRIPTION);
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            self::TOPIC_TITLE.';'.self::EXISTING_TAG_TITLE.';'.self::NEW_DESCRIPTION.';nein;',
            self::TOPIC_TITLE.';Neues Schlagwort;'.self::NEW_DESCRIPTION.';nein;',
        ]);

        $result = $this->import($csv);

        self::assertSame(['imported' => 2, 'withDescription' => 0], $result);
        self::assertSame(self::EXISTING_DESCRIPTION, $this->findTag(self::EXISTING_TAG_TITLE)?->getDescription());
        $newTag = $this->findTag('Neues Schlagwort');
        self::assertInstanceOf(Tag::class, $newTag);
        self::assertNull($newTag->getDescription());
    }

    public function testTooLongDescriptionDoesNotAbortTheImportWithoutThePermission(): void
    {
        $this->disablePermissions([self::PERMISSION_TAG_DESCRIPTION]);
        $csv = $this->csv(self::HEADER_WITH_DESCRIPTION, [
            self::TOPIC_TITLE.';Neues Schlagwort;'.str_repeat('a', self::MAX_DESCRIPTION_LENGTH + 1).';nein;',
        ]);

        $result = $this->import($csv);

        self::assertSame(['imported' => 1, 'withDescription' => 0], $result);
        $newTag = $this->findTag('Neues Schlagwort');
        self::assertInstanceOf(Tag::class, $newTag);
        self::assertNull($newTag->getDescription());
    }

    private function createExistingTag(string $description): void
    {
        $topic = TagTopicFactory::createOne([
            'procedure' => $this->procedure,
            'title'     => self::TOPIC_TITLE,
        ]);
        TagFactory::createOne([
            'topic'       => $topic,
            'title'       => self::EXISTING_TAG_TITLE,
            'description' => $description,
        ]);
    }

    /**
     * @param list<string> $rows
     */
    private function csv(string $header, array $rows): string
    {
        return implode("\n", [$header, ...$rows])."\n";
    }

    /**
     * @return array{imported: int, withDescription: int}
     */
    private function import(string $csv): array
    {
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $csv);
        rewind($stream);

        try {
            return $this->sut->importTags($this->procedure->getId(), $stream);
        } finally {
            fclose($stream);
        }
    }

    private function findTag(string $title): ?Tag
    {
        $this->getEntityManager()->clear();

        foreach ($this->findTopics() as $topic) {
            foreach ($topic->getTags() as $tag) {
                if ($title === $tag->getTitle()) {
                    return $tag;
                }
            }
        }

        return null;
    }

    private function findTopic(string $title): ?TagTopic
    {
        $this->getEntityManager()->clear();

        foreach ($this->findTopics() as $topic) {
            if ($title === $topic->getTitle()) {
                return $topic;
            }
        }

        return null;
    }

    /**
     * @return list<TagTopic>
     */
    private function findTopics(): array
    {
        return $this->getEntityManager()
            ->getRepository(TagTopic::class)
            ->findBy(['procedure' => $this->procedure->getId()]);
    }
}
