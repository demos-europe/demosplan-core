<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Map\Unit;

use DemosEurope\DemosplanAddon\Contracts\Config\GlobalConfigInterface;
use demosplan\DemosPlanCoreBundle\Logic\ContentService;
use demosplan\DemosPlanCoreBundle\Logic\HttpCall;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\Logic\Statement\StatementGeoService;
use demosplan\DemosPlanCoreBundle\Services\DatasheetService;
use demosplan\DemosPlanCoreBundle\Services\Map\GetFeatureInfo;
use InvalidArgumentException;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\NullLogger;
use Tests\Base\UnitTestCase;

class GetFeatureInfoTest extends UnitTestCase
{
    private const PLANNING_AREA_URL = 'https://wms.example.test/planning_areas';

    private (HttpCall&MockObject)|null $httpCall = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->httpCall = $this->createMock(HttpCall::class);
    }

    public function testUnknownInfoTypeDoesNotSendRequest(): void
    {
        $this->httpCall->expects(self::never())->method('request');

        $result = $this->createSut(self::PLANNING_AREA_URL)->getFeatureInfoByType([
            'infotype' => 'plain',
            'params'   => 'SERVICE=WMS',
        ]);

        self::assertSame('', $result);
    }

    public function testPlanningAreaRequestUsesConfiguredUrl(): void
    {
        $expected = ['body' => '<xml/>', 'responseCode' => 200];
        $this->httpCall->expects(self::once())
            ->method('request')
            ->with('GET', self::PLANNING_AREA_URL, ['SERVICE' => 'WMS', 'REQUEST' => 'GetFeatureInfo'])
            ->willReturn($expected);

        $result = $this->createSut(self::PLANNING_AREA_URL)->getPlanningAreaFeatureInfo([
            'url'    => 'https://other.example.test/',
            'params' => 'SERVICE=WMS&REQUEST=GetFeatureInfo',
        ]);

        self::assertSame($expected, $result);
    }

    public function testPlanningAreaRequestWithoutConfiguredUrlPassesEmptyUrl(): void
    {
        $this->httpCall->expects(self::once())
            ->method('request')
            ->with('GET', '', [])
            ->willThrowException(new InvalidArgumentException('URL path needs to be set'));

        $this->expectException(InvalidArgumentException::class);

        $this->createSut('')->getPlanningAreaFeatureInfo(['url' => 'https://other.example.test/']);
    }

    private function createSut(string $planningAreaUrl): GetFeatureInfo
    {
        $sut = new GetFeatureInfo(
            $this->createMock(ContentService::class),
            $this->createMock(CurrentProcedureService::class),
            $this->createMock(DatasheetService::class),
            $this->createMock(GlobalConfigInterface::class),
            $this->httpCall,
            $this->createMock(StatementGeoService::class),
            $planningAreaUrl,
        );
        $sut->setLogger(new NullLogger());

        return $sut;
    }
}
