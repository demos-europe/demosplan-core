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
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Document\ElementsFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\SegmentFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Workflow\PlaceFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Entity\User\User;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\SegmentCustomFieldTestTrait;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

class StatementResourceApiTest extends AbstractApiTest
{
    use SegmentCustomFieldTestTrait;
    use StatementSegmentApiTestTrait;

    private const PERMISSIONS = ['feature_json_api_statement'];

    public function testGetReturnsStatementOfCurrentProcedure(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $statement = $this->createStatementInProcedure($procedure->_real());

        $response = $this->requestStatement($statement, $procedure->_real());

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame($statement->getId(), Json::decodeToArray($response->getContent())['data']['id']);
    }

    public function testGetReturnsNotFoundForStatementOfOtherProcedure(): void
    {
        $currentProcedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $foreignStatement = $this->createStatementInProcedure(ProcedureFactory::new()->withDefaultSettings()->create()->_real());

        $response = $this->requestStatement($foreignStatement, $currentProcedure->_real());

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertStringNotContainsString($foreignStatement->getId(), (string) $response->getContent());
    }

    public function testGetReturnsNotFoundWithoutCurrentProcedure(): void
    {
        $statement = $this->createStatementInProcedure(ProcedureFactory::new()->withDefaultSettings()->create()->_real());

        $response = $this->requestStatement($statement, null);

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    /**
     * Being listed in allowedSegmentAccessProcedures must not widen access if the current user does
     * not own the listed procedure.
     */
    public function testGetReturnsNotFoundForAllowedSegmentAccessProcedureNotOwnedByUser(): void
    {
        $allowedProcedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $currentProcedure = $this->createProcedureAllowingSegmentAccessTo($allowedProcedure->_real());
        $statement = $this->createStatementInProcedure($allowedProcedure->_real());

        $response = $this->requestStatement($statement, $currentProcedure);

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testGetReturnsStatementOfOwnedAllowedSegmentAccessProcedure(): void
    {
        $user = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $this->enablePermissions(self::PERMISSIONS);
        // Logged in before the organisation is read: hydrating it first leaves an unserializable
        // lazy proxy on the user, which KernelBrowser::loginUser() cannot put into the session.
        $this->loginUserForApiPlatform($user);
        $allowedProcedure = ProcedureFactory::new()->withDefaultSettings()->create(['orga' => $user->getOrga()]);
        $currentProcedure = $this->createProcedureAllowingSegmentAccessTo($allowedProcedure->_real());
        $statement = $this->createStatementInProcedure($allowedProcedure->_real());

        $response = $this->sendRequest('/api/3.0/Statement/'.$statement->getId(), 'GET', $user, $currentProcedure);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
    }

    public function testGetIsForbiddenWithoutPermission(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure);

        $response = $this->requestStatement($statement, $procedure, []);

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    }

    private function createStatementInProcedure(Procedure $procedure): Statement
    public function testGetReturnsAssigneeAsClaim(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $assignee = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $statement = $this->createStatementInProcedure($procedure, $assignee);

        $response = $this->requestStatement($statement, $procedure, self::PERMISSIONS, '?include=assignee');

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $content = Json::decodeToArray($response->getContent());
        self::assertSame(['type' => 'Claim', 'id' => $assignee->getId()], $content['data']['relationships']['assignee']['data']);
        $included = $content['included'][0];
        self::assertSame('Claim', $included['type']);
        self::assertSame($assignee->getName(), $included['attributes']['name']);
        self::assertSame((string) $assignee->getOrgaName(), $included['attributes']['orgaName']);
    }

    public function testGetReturnsStatusAndNumberOfSegments(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure);
        foreach ([true, false] as $solved) {
            SegmentFactory::createOne([
                'procedure'                => $procedure,
                'parentStatementOfSegment' => $statement,
                'place'                    => PlaceFactory::createOne(['procedure' => $procedure, 'solved' => $solved])->_real(),
            ]);
        }

        $response = $this->requestStatement($statement, $procedure);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $attributes = Json::decodeToArray($response->getContent())['data']['attributes'];
        self::assertSame('processing', $attributes['status']);
        self::assertSame(2, $attributes['segmentsCount']);
    }

    public function testGetReturnsEmptyAssigneeWithoutClaim(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure);

        $response = $this->requestStatement($statement, $procedure);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $content = Json::decodeToArray($response->getContent());
        self::assertEmpty($content['data']['relationships']['assignee']['data'] ?? null);
    }

    public function testGetHidesAssigneeWithoutAssessmentPermission(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure, $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY));

        $response = $this->requestStatement($statement, $procedure, ['area_search_submitter_in_procedures']);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $content = Json::decodeToArray($response->getContent());
        self::assertEmpty($content['data']['relationships']['assignee']['data'] ?? null);
    }

    public function testGetReturnsTheAttributesOfTheStatementList(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure, null, [
            'name'             => 'Cluster A',
            'clusterStatement' => true,
            'text'             => '<p>Hello</p><script>alert(1)</script>',
            'element'          => ElementsFactory::createOne(['procedure' => $procedure, 'title' => 'Element'])->_real(),
        ]);

        $attributes = Json::decodeToArray($this->requestStatement($statement, $procedure)->getContent())['data']['attributes'];

        self::assertSame('Cluster A', $attributes['name']);
        self::assertTrue($attributes['isCluster']);
        self::assertFalse($attributes['isPlaceholder']);
        self::assertFalse($attributes['textIsTruncated']);
        self::assertStringContainsString('Hello', $attributes['text']);
        self::assertStringNotContainsString('script', $attributes['text']);
        self::assertSame($statement->getOriginalId(), $attributes['originalId']);
        self::assertSame('Element', $attributes['elementTitle']);
    }

    public function testGetReturnsMemoAndCustomFieldsOnlyWithTheirPermissions(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure, null, [
            'memo'         => 'A private note',
            'customFields' => $this->buildCustomFieldValues(['11111111-1111-4111-8111-111111111111' => 'option']),
        ]);

        $without = Json::decodeToArray($this->requestStatement($statement, $procedure)->getContent())['data']['attributes'];
        $with = Json::decodeToArray(
            $this->requestStatement($statement, $procedure, [...self::PERMISSIONS, 'field_statement_memo', 'field_statements_custom_fields'])->getContent()
        )['data']['attributes'];

        self::assertArrayNotHasKey('memo', $without);
        self::assertArrayNotHasKey('customFields', $without);
        self::assertSame('A private note', $with['memo']);
        self::assertSame('11111111-1111-4111-8111-111111111111', $with['customFields'][0]['id']);
    }

    public function testGetHidesAssessmentFieldsWithoutAssessmentPermission(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatementInProcedure($procedure, null, [
            'element' => ElementsFactory::createOne(['procedure' => $procedure, 'title' => 'Element'])->_real(),
        ]);

        $response = $this->requestStatement($statement, $procedure, ['area_search_submitter_in_procedures']);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $attributes = Json::decodeToArray($response->getContent())['data']['attributes'];
        self::assertArrayNotHasKey('originalId', $attributes);
        self::assertArrayNotHasKey('elementTitle', $attributes);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function createStatementInProcedure(Procedure $procedure, ?User $assignee = null, array $attributes = []): Statement
    {
        // Regular statements always have an original statement.
        return StatementFactory::createOne(array_merge([
            'procedure' => $procedure,
            'original'  => StatementFactory::createOne(['procedure' => $procedure]),
            'assignee'  => $assignee,
        ], $attributes))->_real();
    }

    /**
     * @param list<string> $permissions
     */
    private function requestStatement(Statement $statement, ?Procedure $procedure, array $permissions = self::PERMISSIONS, string $query = ''): Response
    {
        return $this->sendSegmentRequest('/api/3.0/Statement/'.$statement->getId().$query, $procedure, $permissions);
    }

    private function createProcedureAllowingSegmentAccessTo(Procedure $allowedProcedure): Procedure
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $procedure->_real()->getSettings()->setAllowedSegmentAccessProcedures(
            new ArrayCollection([$allowedProcedure])
        );
        $procedure->_save();

        return $procedure->_real();
    }
}
