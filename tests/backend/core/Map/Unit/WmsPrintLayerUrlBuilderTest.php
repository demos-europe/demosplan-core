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

use demosplan\DemosPlanCoreBundle\Logic\Map\WmsPrintLayerUrlBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WmsPrintLayerUrlBuilderTest extends TestCase
{
    private const BASE_URL = 'https://example.org/arcgis/services/WMS/MapServer/WMSServer';

    #[DataProvider('urlProvider')]
    public function testBuild(string $storedUrl, bool $isOverlay, string $expectedQuery): void
    {
        // Act
        $url = WmsPrintLayerUrlBuilder::build($storedUrl, '5,6,7', 'EPSG:3857', $isOverlay);

        // Assert
        self::assertSame(self::BASE_URL.'?'.$expectedQuery, $url);
    }

    public static function urlProvider(): array
    {
        $defaults = 'SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=5,6,7&STYLES=&FORMAT=image/png&TRANSPARENT=true&SRS=EPSG:3857';

        return [
            'no query' => [
                self::BASE_URL,
                false,
                $defaults,
            ],
            'single param' => [
                self::BASE_URL.'?SERVICE=WMS',
                true,
                $defaults,
            ],
            'capabilities params in lowercase' => [
                self::BASE_URL.'?request=GetCapabilities&service=WMS',
                true,
                'REQUEST=GetMap&SERVICE=WMS&VERSION=1.1.1&LAYERS=5,6,7&STYLES=&FORMAT=image/png&TRANSPARENT=true&SRS=EPSG:3857',
            ],
            'other params kept, empty ones dropped' => [
                self::BASE_URL.'?map=/srv/rrop.map&format=image/jpeg&',
                false,
                'map=/srv/rrop.map&format=image/jpeg&SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=5,6,7&STYLES=&TRANSPARENT=true&SRS=EPSG:3857',
            ],
            'stored layers, projection and size replaced' => [
                self::BASE_URL.'?LAYERS=1&SRS=EPSG:25832&BBOX=1,2,3,4&WIDTH=10&HEIGHT=10',
                false,
                'LAYERS=5,6,7&SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&STYLES=&FORMAT=image/png&TRANSPARENT=true&SRS=EPSG:3857',
            ],
            'version 1.3.0 uses crs' => [
                self::BASE_URL.'?VERSION=1.3.0&SRS=EPSG:25832',
                false,
                'VERSION=1.3.0&SERVICE=WMS&REQUEST=GetMap&LAYERS=5,6,7&STYLES=&FORMAT=image/png&TRANSPARENT=true&CRS=EPSG:3857',
            ],
            'base layer keeps stored transparency' => [
                self::BASE_URL.'?TRANSPARENT=false',
                false,
                'TRANSPARENT=false&SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=5,6,7&STYLES=&FORMAT=image/png&SRS=EPSG:3857',
            ],
            'overlay is always transparent' => [
                self::BASE_URL.'?transparent=FALSE',
                true,
                'TRANSPARENT=true&SERVICE=WMS&VERSION=1.1.1&REQUEST=GetMap&LAYERS=5,6,7&STYLES=&FORMAT=image/png&SRS=EPSG:3857',
            ],
        ];
    }
}
