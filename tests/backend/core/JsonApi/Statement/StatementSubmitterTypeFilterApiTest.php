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

use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use DemosEurope\DemosplanAddon\Utilities\Json;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Statement;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;
use Tests\Core\JsonApi\StatementSegment\StatementSegmentApiTestTrait;

/**
 * The `submitterType` filter of GET /api/3.0/Statement.
 */
class StatementSubmitterTypeFilterApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    private const ROUTE = '/api/3.0/Statement';
    private const PERMISSIONS = ['feature_json_api_statement'];

    public function testFiltersByCitizen(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $citizen = $this->createStatementSubmittedBy($procedure, $this->getCitizenOrga());
        $this->createStatementSubmittedBy($procedure, OrgaFactory::createOne());
        $this->createStatementSubmittedBy($procedure, null);

        self::assertSame([$citizen->getId()], $this->requestIds('submitterType[]=citizen', $procedure));
    }

    public function testFiltersByInstitutionIncludingStatementsWithoutOrganisation(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $this->createStatementSubmittedBy($procedure, $this->getCitizenOrga());
        $institution = $this->createStatementSubmittedBy($procedure, OrgaFactory::createOne());
        $withoutOrganisation = $this->createStatementSubmittedBy($procedure, null);

        self::assertEqualsCanonicalizing(
            [$institution->getId(), $withoutOrganisation->getId()],
            $this->requestIds('submitterType[]=institution', $procedure)
        );
    }

    public function testBothTypesAndNoParameterMatchEveryStatement(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $expected = [
            $this->createStatementSubmittedBy($procedure, $this->getCitizenOrga())->getId(),
            $this->createStatementSubmittedBy($procedure, OrgaFactory::createOne())->getId(),
            $this->createStatementSubmittedBy($procedure, null)->getId(),
        ];

        self::assertEqualsCanonicalizing($expected, $this->requestIds('submitterType[]=citizen&submitterType[]=institution', $procedure));
        self::assertEqualsCanonicalizing($expected, $this->requestIds('', $procedure));
    }

    public function testKeepsAccessRulesAndOtherProcedures(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $mine = $this->createStatementSubmittedBy($procedure, $this->getCitizenOrga());
        $this->createStatementSubmittedBy($procedure, $this->getCitizenOrga(), ['deleted' => true]);
        $this->createStatementSubmittedBy(ProcedureFactory::new()->withDefaultSettings()->create(), $this->getCitizenOrga());

        self::assertSame([$mine->getId()], $this->requestIds('submitterType[]=citizen', $procedure));
    }

    public function testFilterAgreesWithTheStatementMethods(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $statements = [
            $this->createStatementSubmittedBy($procedure, $this->getCitizenOrga()),
            $this->createStatementSubmittedBy($procedure, OrgaFactory::createOne()),
            $this->createStatementSubmittedBy($procedure, null),
        ];
        $citizenIds = $this->requestIds('submitterType[]=citizen', $procedure);
        $institutionIds = $this->requestIds('submitterType[]=institution', $procedure);

        foreach ($statements as $statement) {
            self::assertSame($statement->isSubmittedByCitizen(), in_array($statement->getId(), $citizenIds, true));
            self::assertSame($statement->isSubmittedByOrganisation(), in_array($statement->getId(), $institutionIds, true));
        }
    }

    public function testRejectsAnUnknownType(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();

        $response = $this->sendSegmentRequest(self::ROUTE.'?submitterType[]=company', $procedure, self::PERMISSIONS);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function createStatementSubmittedBy(Procedure $procedure, ?Orga $organisation, array $attributes = []): Statement
    {
        return StatementFactory::createOne(array_merge([
            'procedure'    => $procedure,
            'organisation' => $organisation,
            // Regular statements always have an original statement; without one it is an original itself.
            'original'     => StatementFactory::createOne(['procedure' => $procedure]),
        ], $attributes));
    }

    private function getCitizenOrga(): Orga
    {
        $citizenOrga = OrgaFactory::find(['id' => UserInterface::ANONYMOUS_USER_ORGA_ID]);
        self::assertInstanceOf(Orga::class, $citizenOrga);

        return $citizenOrga;
    }

    /**
     * @return list<string>
     */
    private function requestIds(string $query, Procedure $procedure): array
    {
        $response = $this->sendSegmentRequest(
            self::ROUTE.('' === $query ? '' : '?'.$query),
            $procedure,
            self::PERMISSIONS
        );
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        return array_column(Json::decodeToArray($response->getContent())['data'], 'id');
    }
}
