<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Logic;

/**
 * Masks credentials in outgoing API requests before they are logged.
 */
class ApiRequestLogMasker
{
    public const MASK = '***';

    private const SENSITIVE_KEY_PATTERN = '/(authorization|password|secret|token|_auth)$/i';
    private const SENSITIVE_QUERY_PATTERN = '/([?&](?:jwt|token|access_token)=)[^&"\s]+/i';

    /**
     * @param array<array-key, mixed> $options
     *
     * @return array<array-key, mixed>
     */
    public function maskOptions(array $options): array
    {
        $masked = [];
        foreach ($options as $key => $value) {
            if (is_string($key) && 1 === preg_match(self::SENSITIVE_KEY_PATTERN, $key)) {
                $masked[$key] = self::MASK;
            } elseif (is_array($value)) {
                $masked[$key] = $this->maskOptions($value);
            } elseif (is_string($value)) {
                $masked[$key] = $this->maskUrl($value);
            } else {
                $masked[$key] = $value;
            }
        }

        return $masked;
    }

    public function maskUrl(string $value): string
    {
        return preg_replace(self::SENSITIVE_QUERY_PATTERN, '$1'.self::MASK, $value) ?? $value;
    }
}
