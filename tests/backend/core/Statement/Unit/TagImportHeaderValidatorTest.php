<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Statement\Unit;

use DemosEurope\DemosplanAddon\Exception\TagImportHeaderException;
use DemosEurope\DemosplanAddon\Validator\TagImportHeaderValidator;
use PHPUnit\Framework\TestCase;

/**
 * Tests the shared {@see TagImportHeaderValidator} the way core uses it, with the core titles.
 */
class TagImportHeaderValidatorTest extends TestCase
{
    private ?TagImportHeaderValidator $sut = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = new TagImportHeaderValidator();
    }

    public function testValidHeadersInAnyOrderAreAccepted(): void
    {
        $titles = ['Textbausteininhalt', 'Thema', 'Bearbeiter*in', 'Schlagwortname', 'Textbaustein (ja/nein)'];

        $this->sut->assertValid($titles, $this->sut->getCoreTitles());

        self::assertSame(1, $this->sut->findColumnIndex($titles, 'Thema'));
    }

    public function testOptionalColumnsMayBeMissing(): void
    {
        $this->sut->assertValid(['Thema', 'Schlagwortname'], $this->sut->getCoreTitles());

        self::assertNull($this->sut->findColumnIndex(['Thema', 'Schlagwortname'], 'Bearbeiter*in'));
    }

    public function testBomWhitespaceCaseAndEmptyCellsAreIgnored(): void
    {
        $titles = ["\xEF\xBB\xBFThema", ' schlagwortname ', '', 'BEARBEITER*IN'];

        $this->sut->assertValid($titles, $this->sut->getCoreTitles());

        self::assertSame(0, $this->sut->findColumnIndex($titles, 'Thema'));
        self::assertSame(3, $this->sut->findColumnIndex($titles, 'Bearbeiter*in'));
    }

    public function testUnknownTitleIsReportedWithClosestValidTitle(): void
    {
        $exception = $this->getException(['Thema', 'Schlagwortname', 'Bearbeiterin']);

        self::assertSame(['Bearbeiterin' => 'Bearbeiter*in'], $exception->getUnknownColumnTitles());
        self::assertFalse($exception->hasNoValidColumnTitles());
        self::assertSame($this->sut->getCoreTitles(), $exception->getValidColumnTitles());
    }

    public function testUnknownTitleWithoutSimilarValidTitleHasNoSuggestion(): void
    {
        $exception = $this->getException(['Thema', 'Schlagwortname', 'Notiz']);

        self::assertSame(['Notiz' => null], $exception->getUnknownColumnTitles());
    }

    public function testMistypedBoilerplateTitleIsNotReadByPosition(): void
    {
        $exception = $this->getException(['Thema', 'Schlagwortname', 'Bearbeiter*in', 'Textbaustein (ja/nei)']);

        self::assertSame(['Textbaustein (ja/nei)' => 'Textbaustein (ja/nein)'], $exception->getUnknownColumnTitles());
    }

    public function testAdditionalValidTitlesOfAnAddonAreAcceptedAndSuggested(): void
    {
        $topicalTitle = 'thematisches Schlagwort (ja/nein)';
        $validTitles = [...$this->sut->getCoreTitles(), $topicalTitle];

        $this->sut->assertValid(['Thema', 'Schlagwortname', $topicalTitle], $validTitles);

        try {
            $this->sut->assertValid(['Thema', 'Schlagwortname', 'thematisches Schlagwort (ja/nei)'], $validTitles);
            self::fail('Expected a TagImportHeaderException');
        } catch (TagImportHeaderException $exception) {
            self::assertSame(['thematisches Schlagwort (ja/nei)' => $topicalTitle], $exception->getUnknownColumnTitles());
        }
    }

    public function testNoValidTitleAtAll(): void
    {
        $exception = $this->getException(['Topic', 'TagName', 'Boilerplate']);

        self::assertTrue($exception->hasNoValidColumnTitles());
        self::assertSame(['Topic', 'TagName', 'Boilerplate'], array_keys($exception->getUnknownColumnTitles()));
    }

    public function testEmptyHeaderRowHasNoValidTitle(): void
    {
        $exception = $this->getException(['', '']);

        self::assertTrue($exception->hasNoValidColumnTitles());
        self::assertSame([], $exception->getUnknownColumnTitles());
    }

    /**
     * @param array<int, string> $titles
     */
    private function getException(array $titles): TagImportHeaderException
    {
        try {
            $this->sut->assertValid($titles, $this->sut->getCoreTitles());
        } catch (TagImportHeaderException $exception) {
            return $exception;
        }

        self::fail('Expected a TagImportHeaderException');
    }
}
