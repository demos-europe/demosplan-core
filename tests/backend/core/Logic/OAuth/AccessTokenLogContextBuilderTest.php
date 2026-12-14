<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Logic\OAuth;

use demosplan\DemosPlanCoreBundle\Logic\OAuth\AccessTokenLogContextBuilder;
use League\OAuth2\Client\Token\AccessToken;
use PHPUnit\Framework\TestCase;

class AccessTokenLogContextBuilderTest extends TestCase
{
    private const SIGNATURE = 'c2VjcmV0LXNpZ25hdHVyZQ';
    private const REFRESH_TOKEN = 'refresh-token-value';
    private const ID_TOKEN = 'id-token-value';

    private ?AccessTokenLogContextBuilder $sut = null;

    protected function setUp(): void
    {
        $this->sut = new AccessTokenLogContextBuilder();
    }

    public function testExposesHeaderAndClaimsButNoCredentials(): void
    {
        $jwt = $this->encodeJwt(
            ['alg' => 'RS256', 'kid' => 'key-1', 'typ' => 'JWT'],
            ['iss' => 'https://keycloak.example/realms/test', 'azp' => 'dplan', 'email' => 'user@example.org'],
        );
        $accessToken = new AccessToken([
            'access_token'  => $jwt,
            'refresh_token' => self::REFRESH_TOKEN,
            'expires'       => 1893456000,
            'id_token'      => self::ID_TOKEN,
        ]);

        $context = $this->sut->build($accessToken);

        self::assertSame('key-1', $context['header']['kid']);
        self::assertSame('dplan', $context['claims']['azp']);
        self::assertSame(1893456000, $context['expires']);
        self::assertTrue($context['hasRefreshToken']);
        self::assertSame(['id_token'], $context['valueKeys']);
        self::assertSame(substr(hash('sha256', $jwt), 0, 12), $context['fingerprint']);

        $serialized = json_encode($context, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString(self::SIGNATURE, $serialized);
        self::assertStringNotContainsString(self::REFRESH_TOKEN, $serialized);
        self::assertStringNotContainsString(self::ID_TOKEN, $serialized);
        self::assertStringNotContainsString($jwt, $serialized);
    }

    public function testReportsParseErrorForNonJwtToken(): void
    {
        $opaqueToken = 'not-a-jwt-but-an-opaque-token';

        $context = $this->sut->build(new AccessToken(['access_token' => $opaqueToken]));

        self::assertArrayHasKey('parseError', $context);
        self::assertSame(strlen($opaqueToken), $context['tokenLength']);
        self::assertFalse($context['hasRefreshToken']);
        self::assertArrayNotHasKey('claims', $context);
        self::assertStringNotContainsString($opaqueToken, json_encode($context, JSON_THROW_ON_ERROR));
    }

    private function encodeJwt(array $header, array $claims): string
    {
        return $this->base64Url(json_encode($header, JSON_THROW_ON_ERROR))
            .'.'.$this->base64Url(json_encode($claims, JSON_THROW_ON_ERROR))
            .'.'.self::SIGNATURE;
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
