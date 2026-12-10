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
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\SegmentFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Workflow\PlaceFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

/**
 * GET /api/3.0/Statement. The single access rules are covered by {@see AccessCheckerTest}, here only
 * the connection between the rules and the collection is checked.
 */
class StatementCollectionApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    private const ROUTE = '/api/3.0/Statement';
    private const PERMISSIONS = ['feature_json_api_statement'];

    public function testGetCollectionReturnsOnlyAccessibleStatements(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $accessible = $this->createStatement($procedure);
        // These two are only created to be the head of a cluster and the parent of a segment; as
        // regular statements they are accessible themselves.
        $clusterHead = $this->createStatement($procedure);
        $segmentParent = $this->createStatement($procedure);
        // Not accessible: of another procedure, deleted, cluster member, segment (the originals the
        // statements above were created from are excluded as well).
        $this->createStatement(ProcedureFactory::new()->withDefaultSettings()->create()->_real());
        $this->createStatement($procedure, ['deleted' => true]);
        $this->createStatement($procedure, ['headStatement' => $clusterHead]);
        SegmentFactory::createOne(['procedure' => $procedure, 'parentStatementOfSegment' => $segmentParent]);

        $ids = $this->requestIds('', $procedure);

        self::assertEqualsCanonicalizing([$accessible->getId(), $clusterHead->getId(), $segmentParent->getId()], $ids);
    }

    public function testGetCollectionIncludesPlaceholdersOnlyIfRequested(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $placeholder = $this->createStatement($procedure, ['movedStatement' => $this->createStatement($procedure)]);

        self::assertNotContains($placeholder->getId(), $this->requestIds('', $procedure));
        self::assertContains($placeholder->getId(), $this->requestIds('includePlaceholders=1', $procedure));
    }

    public function testGetCollectionReturnsStatusAndNumberOfSegments(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $withoutSegments = $this->createStatement($procedure);
        $inProgress = $this->createStatement($procedure);
        foreach ([true, false] as $solved) {
            SegmentFactory::createOne([
                'procedure'                => $procedure,
                'parentStatementOfSegment' => $inProgress,
                'place'                    => PlaceFactory::createOne(['procedure' => $procedure, 'solved' => $solved])->_real(),
            ]);
        }

        $attributes = [];
        foreach ($this->requestCollection('', $procedure)['data'] as $row) {
            $attributes[$row['id']] = $row['attributes'];
        }

        self::assertSame('new', $attributes[$withoutSegments->getId()]['status']);
        self::assertSame(0, $attributes[$withoutSegments->getId()]['segmentsCount']);
        self::assertSame('processing', $attributes[$inProgress->getId()]['status']);
        self::assertSame(2, $attributes[$inProgress->getId()]['segmentsCount']);
    }

    /**
     * The access rules also allow the statements of an owned procedure that the current procedure lists in
     * allowedSegmentAccessProcedures, so the list is not always limited to one procedure.
     */
    public function testGetCollectionCanBeLimitedToOneProcedure(): void
    {
        $user = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $this->enablePermissions(self::PERMISSIONS);
        // Logged in before the organisation is read, see StatementResourceApiTest.
        $this->loginUserForApiPlatform($user);
        $allowedProcedure = ProcedureFactory::new()->withDefaultSettings()->create(['orga' => $user->getOrga()]);
        $currentProcedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $currentProcedure->_real()->getSettings()->setAllowedSegmentAccessProcedures(new ArrayCollection([$allowedProcedure->_real()]));
        $currentProcedure->_save();
        $own = $this->createStatement($currentProcedure->_real());
        $allowed = $this->createStatement($allowedProcedure->_real());

        $ids = fn (string $query): array => $this->getResponseIds(
            $this->sendRequest(self::ROUTE.$query, 'GET', $user, $currentProcedure->_real())
        );

        self::assertEqualsCanonicalizing([$own->getId(), $allowed->getId()], $ids(''));
        self::assertSame([$allowed->getId()], $ids('?filter[procedureId]='.$allowedProcedure->getId()));
    }

    public function testGetCollectionIsForbiddenWithoutPermission(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();

        $response = $this->sendSegmentRequest(self::ROUTE, $procedure, []);

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    }

    public function testGetCollectionIsPaginatedWithoutDuplicatesOrGaps(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $expected = [];
        for ($i = 0; $i < 5; ++$i) {
            $expected[] = $this->createStatement($procedure)->getId();
        }

        $seen = [];
        foreach ([1, 2, 3] as $page) {
            $document = $this->requestCollection("page=$page&itemsPerPage=2", $procedure);
            self::assertSame(5, $document['meta']['totalItems']);
            $seen = [...$seen, ...array_column($document['data'], 'id')];
        }

        self::assertCount(5, $seen);
        self::assertEqualsCanonicalizing($expected, $seen);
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
     * @return list<string>
     */
    private function requestIds(string $query, Procedure $procedure): array
    {
        return array_column($this->requestCollection($query, $procedure)['data'], 'id');
    }

    /**
     * @return array<string, mixed>
     */
    private function requestCollection(string $query, Procedure $procedure): array
    {
        $response = $this->sendSegmentRequest(
            self::ROUTE.('' === $query ? '' : '?'.$query),
            $procedure,
            self::PERMISSIONS
        );

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        return Json::decodeToArray($response->getContent());
    }
}
