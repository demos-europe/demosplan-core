<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Logic\OAuth;

use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Exception as JwtException;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\UnencryptedToken;
use League\OAuth2\Client\Token\AccessTokenInterface;

/**
 * Builds a log context for an OAuth access token that keeps it debuggable
 * without logging anything usable as a credential: the JWT signature,
 * the refresh token and extra token values (e.g. id_token) are never included.
 */
class AccessTokenLogContextBuilder
{
    private const FINGERPRINT_LENGTH = 12;

    /**
     * @return array<string, mixed>
     */
    public function build(AccessTokenInterface $accessToken): array
    {
        $rawToken = (string) $accessToken->getToken();

        $context = [
            'fingerprint'     => substr(hash('sha256', $rawToken), 0, self::FINGERPRINT_LENGTH),
            'expires'         => $accessToken->getExpires(),
            'hasRefreshToken' => null !== $accessToken->getRefreshToken(),
            'valueKeys'       => array_keys($accessToken->getValues()),
        ];

        try {
            $token = (new Parser(new JoseEncoder()))->parse($rawToken);
        } catch (JwtException $e) {
            return $context + [
                'parseError'  => $e->getMessage(),
                'tokenLength' => strlen($rawToken),
            ];
        }

        if (!$token instanceof UnencryptedToken) {
            return $context + ['tokenLength' => strlen($rawToken)];
        }

        return $context + [
            'header' => $token->headers()->all(),
            'claims' => $token->claims()->all(),
        ];
    }
}
