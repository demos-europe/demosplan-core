<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Import;

use demosplan\DemosPlanCoreBundle\Tools\DocxImporterHttp;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\File\File;

class DocxImporterHttpTest extends TestCase
{
    private ?string $docx = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->docx = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($this->docx, 'not parsed by the mock');
    }

    protected function tearDown(): void
    {
        unlink($this->docx);
        parent::tearDown();
    }

    public function testWarningsFromHeadersAreLogged(): void
    {
        $body = '[{"title":"Kapitel","text":"<p>Text</p>","files":null,"nestingLevel":0}]';
        $response = new MockResponse($body, ['response_headers' => [
            'X-Importer-Warning-Count' => '2',
            'X-Importer-Warnings'      => '["Image \'a.wmf\' skipped","Section \'1 Räume\': Table imported as plain text"]',
        ]]);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(
            'DOCX import simplified content',
            [
                'procedureId' => 'procedure-1',
                'elementId'   => 'element-1',
                'count'       => 2,
                'warnings'    => ["Image 'a.wmf' skipped", "Section '1 Räume': Table imported as plain text"],
            ]
        );

        $result = $this->importer($response, $logger)->importDocx(new File($this->docx), 'element-1', 'procedure-1', 'paragraph');

        self::assertSame('Kapitel', $result['paragraphs'][0]['title']);
    }

    public function testNothingIsLoggedWithoutWarnings(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('warning');

        $result = $this->importer(new MockResponse('[]'), $logger)->importDocx(new File($this->docx), 'element-1', 'procedure-1', 'paragraph');

        self::assertSame([], $result['paragraphs']);
    }

    private function importer(MockResponse $response, LoggerInterface $logger): DocxImporterHttp
    {
        return new DocxImporterHttp(
            new MockHttpClient($response),
            $logger,
            new ParameterBag(['docx_importer_route' => 'http://importer.test'])
        );
    }
}
