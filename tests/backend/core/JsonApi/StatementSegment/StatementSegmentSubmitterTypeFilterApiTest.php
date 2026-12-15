<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi\StatementSegment;

use DemosEurope\DemosplanAddon\Contracts\Entities\UserInterface;
use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Orga\OrgaFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Statement\StatementFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\Procedure;
use demosplan\DemosPlanCoreBundle\Entity\Statement\Segment;
use demosplan\DemosPlanCoreBundle\Entity\User\Orga;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\AbstractApiTest;

/**
 * The `submitterType` filter of GET /api/3.0/StatementSegment.
 */
class StatementSegmentSubmitterTypeFilterApiTest extends AbstractApiTest
{
    use StatementSegmentApiTestTrait;

    public function testFiltersByCitizen(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $citizen = $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga());
        $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga());
        $this->createSegmentSubmittedBy($procedure, null);

        $ids = $this->requestCollectionIds('submitterType[]=citizen', $procedure);

        self::assertSame([$citizen->getId()], $ids);
    }

    public function testFiltersByInstitutionIncludingStatementsWithoutOrganisation(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga());
        $institution = $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga());
        $withoutOrganisation = $this->createSegmentSubmittedBy($procedure, null);

        $ids = $this->requestCollectionIds('submitterType[]=institution', $procedure);

        self::assertEqualsCanonicalizing([$institution->getId(), $withoutOrganisation->getId()], $ids);
    }

    public function testBothTypesMatchEverySegment(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $citizen = $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga());
        $institution = $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga());
        $withoutOrganisation = $this->createSegmentSubmittedBy($procedure, null);

        $ids = $this->requestCollectionIds('submitterType[]=citizen&submitterType[]=institution', $procedure);

        self::assertEqualsCanonicalizing([$citizen->getId(), $institution->getId(), $withoutOrganisation->getId()], $ids);
    }

    public function testNoParameterMatchesEverySegment(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $citizen = $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga());
        $institution = $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga());

        $ids = $this->requestCollectionIds('', $procedure);

        self::assertEqualsCanonicalizing([$citizen->getId(), $institution->getId()], $ids);
    }

    public function testCombinesWithOtherFiltersUsingAnd(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $assignee = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $matchesBoth = $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga(), ['assignee' => $assignee]);
        $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga());
        $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga(), ['assignee' => $assignee]);

        $ids = $this->requestCollectionIds('submitterType[]=citizen&assignee.id='.$assignee->getId(), $procedure);

        self::assertSame([$matchesBoth->getId()], $ids);
    }

    /**
     * The list always sends a filter on the parent statement's procedure next to the submitter type,
     * so both filters have to work on the same query.
     */
    public function testCombinesWithFiltersOnTheParentStatement(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $matches = $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga(), ['text' => 'alpha']);
        $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga());

        $ids = $this->requestCollectionIds(
            'submitterType[]=citizen&parentStatementOfSegment.procedure.id='.$procedure->getId().'&text=alpha',
            $procedure
        );

        self::assertSame([$matches->getId()], $ids);
    }

    public function testDoesNotLeakSegmentsOfAnotherProcedure(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $otherProcedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $mine = $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga());
        $this->createSegmentSubmittedBy($otherProcedure, $this->getCitizenOrga());

        $ids = $this->requestCollectionIds('submitterType[]=citizen', $procedure);

        self::assertSame([$mine->getId()], $ids);
    }

    /**
     * The filter must give the same answer as the methods of the statement for every kind of submitter.
     */
    public function testFilterAgreesWithTheStatementMethods(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $segments = [
            $this->createSegmentSubmittedBy($procedure, $this->getCitizenOrga()),
            $this->createSegmentSubmittedBy($procedure, $this->createInstitutionOrga()),
            $this->createSegmentSubmittedBy($procedure, null),
        ];
        $citizenIds = $this->requestCollectionIds('submitterType[]=citizen', $procedure);
        $institutionIds = $this->requestCollectionIds('submitterType[]=institution', $procedure);

        foreach ($segments as $segment) {
            $statement = $segment->getParentStatementOfSegment();
            self::assertSame($statement->isSubmittedByCitizen(), in_array($segment->getId(), $citizenIds, true));
            self::assertSame($statement->isSubmittedByOrganisation(), in_array($segment->getId(), $institutionIds, true));
        }
    }

    public function testRejectsAnUnknownType(): void
    {
        $procedure = ProcedureFactory::new()->withDefaultSettings()->create();

        $response = $this->sendSegmentRequest(
            self::SEGMENT_COLLECTION_ROUTE.'?submitterType[]=company',
            $procedure
        );

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    /**
     * @param array<string, mixed> $attributes additional or overriding segment attributes
     */
    private function createSegmentSubmittedBy(Procedure $procedure, ?Orga $organisation, array $attributes = []): Segment
    {
        return $this->createSegmentInProcedure($procedure, array_merge([
            'parentStatementOfSegment' => StatementFactory::createOne([
                'procedure'    => $procedure,
                'organisation' => $organisation,
            ])->_real(),
        ], $attributes));
    }

    private function getCitizenOrga(): Orga
    {
        $citizenOrga = OrgaFactory::find(['id' => UserInterface::ANONYMOUS_USER_ORGA_ID]);
        self::assertInstanceOf(Orga::class, $citizenOrga->_real());

        return $citizenOrga->_real();
    }

    private function createInstitutionOrga(): Orga
    {
        return OrgaFactory::createOne()->_real();
    }
}
