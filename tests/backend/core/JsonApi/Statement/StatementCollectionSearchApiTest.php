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

use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

/**
 * The text search (`search[value]`, `search[fieldsToSearch]`) of GET /api/3.0/Statement.
 *
 * The test index of Elasticsearch holds no statements, so these tests cover the connection between the
 * parameter, the search and the list; which statements Elasticsearch finds is not tested here.
 */
class StatementCollectionSearchApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    public function testGetCollectionIsNotLimitedWithoutSearchTerm(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatement($procedure);

        self::assertSame([$statement->getId()], $this->requestIds('', $procedure));
        // the page sends an empty search term when nothing is searched
        self::assertSame([$statement->getId()], $this->requestIds('search[value]=', $procedure));
    }

    public function testGetCollectionIsEmptyIfNothingMatchesTheSearchTerm(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $this->createStatement($procedure);

        self::assertSame([], $this->requestIds('search[value]=no-statement-contains-this', $procedure));
        self::assertSame([], $this->requestIds('search[value]=no-statement-contains-this&search[fieldsToSearch][]=statementText', $procedure));
    }

    public function testGetCollectionRejectsAMalformedSearch(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();

        $response = $this->sendSegmentRequest('/api/3.0/Statement?search=text', $procedure, ['feature_json_api_statement']);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    private function createStatement(Procedure $procedure): Statement
    {
        // Regular statements always have an original statement.
        return StatementFactory::createOne([
            'procedure' => $procedure,
            'original'  => StatementFactory::createOne(['procedure' => $procedure]),
        ])->_real();
    }

    /**
     * @return list<string>
     */
    private function requestIds(string $query, Procedure $procedure): array
    {
        $response = $this->sendSegmentRequest('/api/3.0/Statement?'.$query, $procedure, ['feature_json_api_statement']);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), $response->getContent());

        return array_column(Json::decodeToArray($response->getContent())['data'], 'id');
    }
}
