<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Logic;

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\Logic\ProcedureAccessEvaluator;
use Tests\Base\FunctionalTestCase;

class ProcedureAccessEvaluatorTest extends FunctionalTestCase
{
    /** @var ProcedureAccessEvaluator|null */
    protected $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sut = self::getContainer()->get(ProcedureAccessEvaluator::class);
    }

    public function testFilterNonOwnedProcedureIdsReturnsListWhenLeadingProceduresAreNotOwned(): void
    {
        $user = $this->getUserReference(LoadUserData::TEST_USER_FP_ONLY);
        $notOwnedProcedure = ProcedureFactory::new()->withDefaultSettings()->create();
        $ownedProcedure = ProcedureFactory::new()
            ->withDefaultSettings()
            ->create(['orga' => $user->getOrga()]);

        $procedureIds = $this->sut->filterNonOwnedProcedureIds(
            $user,
            $notOwnedProcedure,
            $ownedProcedure
        );

        self::assertSame([$ownedProcedure->getId()], $procedureIds);
    }
}
