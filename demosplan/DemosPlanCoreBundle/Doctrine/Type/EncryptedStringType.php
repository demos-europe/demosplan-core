<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Doctrine\Type;

use demosplan\DemosPlanCoreBundle\Exception\CryptoException;
use demosplan\DemosPlanCoreBundle\Utilities\Crypto\SecretEncryptor;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;
use Psr\Log\LoggerInterface;

/**
 * Doctrine DBAL type that transparently encrypts values before storing
 * and decrypts them when reading from the database.
 *
 * Uses SecretEncryptor (libsodium XSalsa20-Poly1305) under the hood.
 */
class EncryptedStringType extends StringType
{
    final public const DPLAN_ENCRYPTED_STRING = 'dplan.encrypted_string';

    private static ?SecretEncryptor $encryptor = null;

    private static ?LoggerInterface $logger = null;

    /**
     * Called once by a compiler pass or service bootstrap to inject the encryptor.
     */
    public static function setEncryptor(SecretEncryptor $encryptor): void
    {
        self::$encryptor = $encryptor;
    }

    public static function setLogger(LoggerInterface $logger): void
    {
        self::$logger = $logger;
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        return $this->getEncryptor()->encrypt((string) $value);
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        try {
            return $this->getEncryptor()->decrypt((string) $value);
        } catch (CryptoException $e) {
            // Legacy plaintext value not yet encrypted — return as-is.
            // It will be encrypted on next persist/flush.
            self::$logger?->warning(
                'Encrypted column value could not be decrypted, returning stored value as-is',
                ['reason' => $e->getMessage()]
            );

            return (string) $value;
        }
    }

    public function getName(): string
    {
        return self::DPLAN_ENCRYPTED_STRING;
    }

    private function getEncryptor(): SecretEncryptor
    {
        if (!self::$encryptor instanceof SecretEncryptor) {
            throw new CryptoException('EncryptedStringType requires a SecretEncryptor. Ensure the EncryptedStringTypeInitializer listener is registered.');
        }

        return self::$encryptor;
    }
}
