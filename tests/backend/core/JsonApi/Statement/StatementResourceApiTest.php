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

use DemosEurope\DemosplanAddon\Contracts\Entities\StatementAttachmentInterface;
use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\FileFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\StatementAttachmentFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

class StatementResourceApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    /**
     * With sparse fieldsets the JSON:API provider only includes a relationship if the key of its
     * `fields[...]` entry equals an entry of `include`, so the keys are the relationship paths
     * (not the resource type names).
     */
    private const INCLUDE_QUERY = 'include=sourceAttachment,sourceAttachment.file&fields[Statement]=externId,sourceAttachment&fields[sourceAttachment]=file&fields[sourceAttachment.file]=hash';

    public function testIncludesSourceAttachmentWithFileHash(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        [$statement, $attachmentId, $fileId] = $this->createStatementWithAttachment($procedure, StatementAttachmentInterface::SOURCE_STATEMENT, 'hash-of-source');

        $document = $this->requestStatement($statement, $procedure, $this->allPermissions());

        $relationship = $document['data']['relationships']['sourceAttachment']['data'];
        self::assertSame([['type' => 'SourceStatementAttachment', 'id' => $attachmentId]], $relationship);
        $included = $this->indexIncluded($document);
        self::assertSame($fileId, $included['SourceStatementAttachment'][$attachmentId]['relationships']['file']['data']['id']);
        self::assertSame('hash-of-source', $included['File'][$fileId]['attributes']['hash']);
    }

    public function testIncludesSourceAttachmentWithoutSparseFieldsets(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        [$statement, $attachmentId, $fileId] = $this->createStatementWithAttachment($procedure, StatementAttachmentInterface::SOURCE_STATEMENT, 'hash-of-source');

        $document = $this->requestStatement($statement, $procedure, $this->allPermissions(), 'include=sourceAttachment.file');

        $included = $this->indexIncluded($document);
        self::assertSame('source_statement', $included['SourceStatementAttachment'][$attachmentId]['attributes']['attachmentType']);
        self::assertSame('hash-of-source', $included['File'][$fileId]['attributes']['hash']);
    }

    public function testReturnsEmptyRelationshipWithoutAttachments(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $statement = StatementFactory::createOne(['procedure' => $procedure])->_real();

        $document = $this->requestStatement($statement, $procedure, $this->allPermissions());

        self::assertSame([], $document['data']['relationships']['sourceAttachment']['data']);
    }

    public function testOnlySourceAttachmentsAreReturned(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        [$statement, $sourceAttachmentId] = $this->createStatementWithAttachment($procedure, StatementAttachmentInterface::SOURCE_STATEMENT, 'source');
        StatementAttachmentFactory::createOne([
            'statement' => $statement,
            'type'      => StatementAttachmentInterface::GENERIC,
            'file'      => FileFactory::createOne(['hash' => 'generic']),
        ]);

        $document = $this->requestStatement($statement, $procedure, $this->allPermissions());

        $ids = array_column($document['data']['relationships']['sourceAttachment']['data'], 'id');
        self::assertSame([$sourceAttachmentId], $ids);
    }

    public function testFileIsOmittedWithoutSourceStatementPermission(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        [$statement] = $this->createStatementWithAttachment($procedure, StatementAttachmentInterface::SOURCE_STATEMENT, 'hash');

        $document = $this->requestStatement($statement, $procedure, ['feature_json_api_statement', 'area_admin_statement_list']);

        self::assertSame([], $document['data']['relationships']['sourceAttachment']['data']);
        self::assertArrayNotHasKey('included', $document);
    }

    public function testFileHashIsOmittedWithoutFilePermission(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        [$statement, $attachmentId] = $this->createStatementWithAttachment($procedure, StatementAttachmentInterface::SOURCE_STATEMENT, 'hash');

        $document = $this->requestStatement($statement, $procedure, ['feature_json_api_statement', 'feature_read_source_statement_via_api']);

        $included = $this->indexIncluded($document);
        self::assertArrayNotHasKey('File', $included);
        self::assertNull($included['SourceStatementAttachment'][$attachmentId]['relationships']['file']['data'] ?? null);
    }

    /**
     * @return list<string>
     */
    private function allPermissions(): array
    {
        return ['feature_json_api_statement', 'area_admin_statement_list', 'feature_read_source_statement_via_api'];
    }

    /**
     * @return array{0: Statement, 1: string, 2: string} statement, attachment id, file id
     */
    private function createStatementWithAttachment(Procedure $procedure, string $type, string $hash): array
    {
        $statement = StatementFactory::createOne(['procedure' => $procedure])->_real();
        $file = FileFactory::createOne(['hash' => $hash])->_real();
        $attachment = StatementAttachmentFactory::createOne([
            'statement' => $statement,
            'type'      => $type,
            'file'      => $file,
        ])->_real();

        return [$statement, $attachment->getId(), $file->getIdent()];
    }

    /**
     * @param list<string> $permissions
     *
     * @return array<string, mixed>
     */
    private function requestStatement(Statement $statement, Procedure $procedure, array $permissions, string $query = self::INCLUDE_QUERY): array
    {
        $response = $this->sendSegmentRequest(
            '/api/3.0/Statement/'.$statement->getId().'?'.$query,
            $procedure,
            $permissions
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        return Json::decodeToArray($response->getContent());
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, array<string, array<string, mixed>>> included resources by type and id
     */
    private function indexIncluded(array $document): array
    {
        $indexed = [];
        foreach ($document['included'] ?? [] as $resource) {
            $indexed[$resource['type']][$resource['id']] = $resource;
        }

        return $indexed;
    }
}
