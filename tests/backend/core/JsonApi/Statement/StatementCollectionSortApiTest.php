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
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Document\ElementsFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementMetaFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

/**
 * Sorting (`order[...]`) of GET /api/3.0/Statement.
 */
class StatementCollectionSortApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    /**
     * Every key of the list is resolved against the Doctrine entity (some through a relation), so a wrong
     * path would be an error instead of a sorted list.
     *
     * @dataProvider sortKeyProvider
     */
    public function testEverySortKeyIsAccepted(string $key): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatement($procedure);

        self::assertSame([$statement->getId()], $this->requestIds("order[$key]=asc", $procedure));
        self::assertSame([$statement->getId()], $this->requestIds("order[$key]=desc", $procedure));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sortKeyProvider(): array
    {
        $keys = ['submitDate', 'submitName', 'internId', 'initialOrganisationName', 'elementTitle', 'documentTitle', 'paragraphTitle'];

        return array_combine($keys, array_map(static fn (string $key): array => [$key], $keys));
    }

    public function testGetCollectionSortsBySubmitName(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $berta = $this->createStatementWithSubmitName($procedure, 'Berta');
        $anton = $this->createStatementWithSubmitName($procedure, 'Anton');
        $clara = $this->createStatementWithSubmitName($procedure, 'Clara');

        self::assertSame(
            [$anton->getId(), $berta->getId(), $clara->getId()],
            $this->requestIds('order[submitName]=asc', $procedure)
        );
        self::assertSame(
            [$clara->getId(), $berta->getId(), $anton->getId()],
            $this->requestIds('order[submitName]=desc', $procedure)
        );
    }

    /**
     * A statement without element is still part of the list, whatever the sorting.
     */
    public function testGetCollectionSortsByElementTitleAndKeepsStatementsWithoutElement(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $second = $this->createStatement($procedure, ['element' => ElementsFactory::createOne(['procedure' => $procedure, 'title' => 'B element'])]);
        $first = $this->createStatement($procedure, ['element' => ElementsFactory::createOne(['procedure' => $procedure, 'title' => 'A element'])]);
        $withoutElement = $this->createStatement($procedure);

        $ascending = $this->requestIds('order[elementTitle]=asc', $procedure);
        $descending = $this->requestIds('order[elementTitle]=desc', $procedure);

        self::assertEqualsCanonicalizing([$first->getId(), $second->getId(), $withoutElement->getId()], $ascending);
        self::assertSame([$first->getId(), $second->getId()], array_values(array_diff($ascending, [$withoutElement->getId()])));
        self::assertSame([$second->getId(), $first->getId()], array_values(array_diff($descending, [$withoutElement->getId()])));
    }

    /**
     * The keys are applied in the order they are declared on the resource, not in the order of the query.
     * The plan document sort of the page relies on it: it sorts by element, document and paragraph in
     * this order.
     */
    public function testGetCollectionAppliesTheSortKeysInTheDeclaredOrder(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $elementA = ElementsFactory::createOne(['procedure' => $procedure, 'title' => 'A element']);
        $elementB = ElementsFactory::createOne(['procedure' => $procedure, 'title' => 'B element']);
        $anton = $this->createStatementWithSubmitName($procedure, 'Anton', ['element' => $elementB]);
        $bertaSecond = $this->createStatementWithSubmitName($procedure, 'Berta', ['element' => $elementB]);
        $bertaFirst = $this->createStatementWithSubmitName($procedure, 'Berta', ['element' => $elementA]);

        // submitName is declared before elementTitle, so it is the first sort key although it is last in the query
        $ids = $this->requestIds('order[elementTitle]=asc&order[submitName]=asc', $procedure);

        self::assertSame([$anton->getId(), $bertaFirst->getId(), $bertaSecond->getId()], $ids);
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
     * @param array<string, mixed> $attributes
     */
    private function createStatementWithSubmitName(Procedure $procedure, string $submitName, array $attributes = []): Statement
    {
        $statement = $this->createStatement($procedure, $attributes);
        StatementMetaFactory::createOne(['statement' => $statement, 'submitName' => $submitName]);

        return $statement;
    }

    /**
     * @return list<string> the ids of the statements, in the order of the response
     */
    private function requestIds(string $query, Procedure $procedure): array
    {
        $response = $this->sendSegmentRequest("/api/3.0/Statement?$query", $procedure, ['feature_json_api_statement']);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), $response->getContent());

        return array_column(Json::decodeToArray($response->getContent())['data'], 'id');
    }
}
