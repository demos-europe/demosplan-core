<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\JsonApi\Functional;

use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureFactory;
use demosplan\DemosPlanCoreBundle\DataGenerator\Factory\Procedure\ProcedureSettingsFactory;
use demosplan\DemosPlanCoreBundle\Entity\Procedure\ProcedureSettings;
use demosplan\DemosPlanCoreBundle\Exception\InvalidArgumentException;
use demosplan\DemosPlanCoreBundle\Logic\Procedure\CurrentProcedureService;
use demosplan\DemosPlanCoreBundle\ResourceTypes\ProcedureMapSettingResourceType;
use EDT\Wrapping\EntityData;
use Tests\Base\FunctionalTestCase;

class ProcedureMapSettingResourceTypeTest extends FunctionalTestCase
{
    // Stored as ProcedureSettings::boundingBox (API "mapExtent") and ::mapExtent (API "boundingBox").
    private const STORED_MAP_EXTENT = '702340.21,6561641.84,762893.13,6594351.50';
    private const STORED_INITIAL_VIEW = '720000,6570000,740000,6580000';

    protected ?ProcedureMapSettingResourceType $sut = null;

    private ?ProcedureSettings $procedureSettings = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loginTestUser();
        $this->enablePermissions(['area_admin_map', 'feature_map_max_extent']);

        $procedure = ProcedureFactory::createOne();
        $this->procedureSettings = ProcedureSettingsFactory::createOne([
            'procedure'   => $procedure,
            'boundingBox' => self::STORED_MAP_EXTENT,
            'mapExtent'   => self::STORED_INITIAL_VIEW,
        ]);
        $this->getContainer()->get(CurrentProcedureService::class)->setProcedure($procedure);

        $this->sut = $this->getContainer()->get(ProcedureMapSettingResourceType::class);
    }

    public function testUpdatesBothExtentsWhenNewInitialViewIsOutsideTheStoredMapExtent(): void
    {
        // Act
        $this->update([
            'mapExtent'   => $this->extent(786030.59, 6567649.83, 805297.43, 6578057.45),
            'boundingBox' => $this->extent(796165.82, 6569722.53, 797266.78, 6570317.26),
        ]);

        // Assert
        self::assertSame('786030.59,6567649.83,805297.43,6578057.45', $this->procedureSettings->getBoundingBox());
        self::assertSame('796165.82,6569722.53,797266.78,6570317.26', $this->procedureSettings->getMapExtent());
    }

    public function testRejectsInitialViewLargerThanTheRequestedMapExtent(): void
    {
        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        $this->update([
            'mapExtent'   => $this->extent(1019763.47, 6755935.94, 1107840.45, 6803513.64),
            'boundingBox' => $this->extent(804145.13, 6617690.94, 1409674.34, 6944787.60),
        ]);
    }

    public function testRejectsInitialViewOutsideTheStoredMapExtent(): void
    {
        // Act
        $this->assertRejectedAndUnchanged([
            'boundingBox' => $this->extent(796165.82, 6569722.53, 797266.78, 6570317.26),
        ]);
    }

    public function testRejectsMapExtentNotContainingTheStoredInitialView(): void
    {
        // Act
        $this->assertRejectedAndUnchanged([
            'mapExtent' => $this->extent(786030.59, 6567649.83, 805297.43, 6578057.45),
        ]);
    }

    private function assertRejectedAndUnchanged(array $attributes): void
    {
        try {
            $this->update($attributes);
            self::fail('Expected the update to be rejected.');
        } catch (InvalidArgumentException) {
            // Assert
            self::assertSame(self::STORED_MAP_EXTENT, $this->procedureSettings->getBoundingBox());
            self::assertSame(self::STORED_INITIAL_VIEW, $this->procedureSettings->getMapExtent());
        }
    }

    private function update(array $attributes): void
    {
        $this->sut->updateEntity(
            $this->procedureSettings->getId(),
            new EntityData(ProcedureMapSettingResourceType::getName(), $attributes, [], [])
        );
    }

    private function extent(float $minX, float $minY, float $maxX, float $maxY): array
    {
        return [
            'start' => ['latitude' => $minX, 'longitude' => $minY],
            'end'   => ['latitude' => $maxX, 'longitude' => $maxY],
        ];
    }
}
