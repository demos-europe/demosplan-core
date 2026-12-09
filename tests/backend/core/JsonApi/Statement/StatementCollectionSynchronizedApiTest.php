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
use demosplan\DemosPlanCoreBundle\Entity\EntitySyncLink;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureCoupleToken;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

/**
 * GET /api/3.0/Statement: the attribute `synchronized` exists only in a source procedure that is
 * coupled to another procedure.
 */
class StatementCollectionSynchronizedApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    private const ROUTE = '/api/3.0/Statement';
    private const PERMISSIONS = ['feature_json_api_statement'];

    public function testSynchronizedStatementsAreMarkedInCoupledSourceProcedure(): void
    {
        $source = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $synchronized = $this->createStatement($source);
        $notSynchronized = $this->createStatement($source);
        $entityManager = $this->getEntityManager();
        $emptyTarget = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $token = new ProcedureCoupleToken($entityManager->find(Procedure::class, $source->getId()), 'abcdefghijkl');
        $token->setTargetProcedure($entityManager->find(Procedure::class, $emptyTarget->getId()));
        $entityManager->persist($token);
        $entityManager->flush();

        // The target statement only exists after the coupling, as the target has to be empty before.
        $targetStatement = $this->createStatement($emptyTarget);
        $entityManager->persist(new EntitySyncLink($synchronized, $targetStatement));
        $entityManager->flush();

        $attributes = $this->requestAttributes($source);

        self::assertTrue($attributes[$synchronized->getId()]['synchronized']);
        self::assertFalse($attributes[$notSynchronized->getId()]['synchronized']);
    }

    public function testNothingIsSynchronizedWithoutCoupling(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create()->_real();
        $statement = $this->createStatement($procedure);

        $attributes = $this->requestAttributes($procedure);

        self::assertFalse($attributes[$statement->getId()]['synchronized']);
    }

    /**
     * @return array<string, array<string, mixed>> the attributes keyed by statement id
     */
    private function requestAttributes(Procedure $procedure): array
    {
        $response = $this->sendSegmentRequest(self::ROUTE, $procedure, self::PERMISSIONS);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $attributes = [];
        foreach (Json::decodeToArray($response->getContent())['data'] as $row) {
            $attributes[$row['id']] = $row['attributes'];
        }

        return $attributes;
    }

    private function createStatement(Procedure $procedure): Statement
    {
        return StatementFactory::createOne([
            'procedure' => $procedure,
            'original'  => StatementFactory::createOne(['procedure' => $procedure]),
        ])->_real();
    }
}
