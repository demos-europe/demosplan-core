<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Logic\Map;

/**
 * Builds the GetMap url the map screenshot requests for a stored WMS layer url.
 *
 * Every parameter is sent once, matched case-insensitively: some servers (e.g. ArcGIS) answer
 * requests with a repeated parameter with a ServiceExceptionReport instead of an image.
 * The projection always replaces a stored one, as the screenshot's bbox is given in it.
 */
final class WmsPrintLayerUrlBuilder
{
    private const DEFAULT_VERSION = '1.1.1';

    public static function build(string $storedUrl, string $layers, string $projection, bool $isOverlay): string
    {
        [$baseUrl, $query] = array_pad(explode('?', str_replace(' ', '', $storedUrl), 2), 2, '');

        $params = [];
        foreach (explode('&', $query) as $param) {
            if ('' === $param) {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $param, 2), 2, '');
            $params[strtoupper($key)] = [$key, $value];
        }

        $version = $params['VERSION'][1] ?? self::DEFAULT_VERSION;
        $projectionKey = version_compare($version, '1.3', '>=') ? 'CRS' : 'SRS';
        // the screenshotter appends bbox, width and height itself
        unset($params['CRS'], $params['SRS'], $params['BBOX'], $params['WIDTH'], $params['HEIGHT']);

        $params['SERVICE'] = ['SERVICE', 'WMS'];
        $params['VERSION'] = ['VERSION', $version];
        $params['REQUEST'] = ['REQUEST', 'GetMap'];
        $params['LAYERS'] = ['LAYERS', $layers];
        $params['STYLES'] ??= ['STYLES', ''];
        $params['FORMAT'] ??= ['FORMAT', 'image/png'];
        if ($isOverlay || !isset($params['TRANSPARENT'])) {
            $params['TRANSPARENT'] = ['TRANSPARENT', 'true'];
        }
        $params[$projectionKey] = [$projectionKey, $projection];

        $query = implode('&', array_map(
            static fn (array $param): string => $param[0].'='.$param[1],
            $params
        ));

        return $baseUrl.'?'.$query;
    }
}
