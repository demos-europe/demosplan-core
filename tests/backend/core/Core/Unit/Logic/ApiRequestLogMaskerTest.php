<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Unit\Logic;

use demosplan\DemosPlanCoreBundle\Logic\ApiRequestLogMasker;
use PHPUnit\Framework\TestCase;

class ApiRequestLogMaskerTest extends TestCase
{
    private const SECRET = 'very-secret-value';
    private const MASK = ApiRequestLogMasker::MASK;

    private ?ApiRequestLogMasker $sut = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sut = new ApiRequestLogMasker();
    }

    public function testMasksTokenRequestPassword(): void
    {
        $masked = $this->sut->maskOptions([
            'form_params' => [
                'grant_type' => 'password',
                'username'   => 'pipeline-user',
                'password'   => self::SECRET,
            ],
        ]);

        self::assertSame(
            ['form_params' => ['grant_type' => 'password', 'username' => 'pipeline-user', 'password' => self::MASK]],
            $masked
        );
    }

    public function testMasksAuthorizationHeader(): void
    {
        $masked = $this->sut->maskOptions([
            'http_errors' => false,
            'headers'     => ['Authorization' => 'Bearer '.self::SECRET, 'Accept' => 'application/json'],
        ]);

        self::assertSame(
            ['http_errors' => false, 'headers' => ['Authorization' => self::MASK, 'Accept' => 'application/json']],
            $masked
        );
    }

    public function testMasksNestedAuthorizationParametersAndUrlTokens(): void
    {
        $masked = $this->sut->maskOptions([
            'json' => [
                'data' => [
                    'attributes' => [
                        'pipeline_id' => 'pipeline-1',
                        'parameters'  => [
                            'de.demos-deutschland.URLSource:0:authorization' => 'Basic '.self::SECRET,
                            'de.demos-deutschland.URLSource:0:URL'           => 'https://host.example/api/ai/file/p/h?jwt='.self::SECRET,
                        ],
                        'error_url'  => 'https://host.example/api/ai/error/1?a=1&jwt='.self::SECRET.'&b=2',
                        'error_auth' => 'Basic '.self::SECRET,
                    ],
                ],
            ],
        ]);

        $attributes = $masked['json']['data']['attributes'];
        self::assertSame('pipeline-1', $attributes['pipeline_id']);
        self::assertSame(self::MASK, $attributes['parameters']['de.demos-deutschland.URLSource:0:authorization']);
        self::assertSame('https://host.example/api/ai/file/p/h?jwt='.self::MASK, $attributes['parameters']['de.demos-deutschland.URLSource:0:URL']);
        self::assertSame('https://host.example/api/ai/error/1?a=1&jwt='.self::MASK.'&b=2', $attributes['error_url']);
        self::assertSame(self::MASK, $attributes['error_auth']);
        self::assertStringNotContainsString(self::SECRET, json_encode($masked, JSON_THROW_ON_ERROR));
    }

    public function testMaskUrlKeepsUrlsWithoutTokens(): void
    {
        $url = 'https://host.example/artifacts/result/1?bucket_name=b&mime_type=image/png';

        self::assertSame($url, $this->sut->maskUrl($url));
        self::assertSame('https://host.example/x?token='.self::MASK, $this->sut->maskUrl('https://host.example/x?token='.self::SECRET));
    }
}
