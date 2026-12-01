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
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

class StatementResourceApiTest extends AbstractApiTest
{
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
    {
        // Regular statements always have an original statement.
        return StatementFactory::createOne([
            'procedure' => $procedure,
            'original'  => StatementFactory::createOne(['procedure' => $procedure]),
        ])->_real();
    }

    /**
     * @param list<string> $permissions
     */
    private function requestStatement(Statement $statement, ?Procedure $procedure, array $permissions = self::PERMISSIONS): Response
    {
        return $this->sendSegmentRequest('/api/3.0/Statement/'.$statement->getId(), $procedure, $permissions);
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
