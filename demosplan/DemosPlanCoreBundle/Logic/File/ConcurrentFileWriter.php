<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace demosplan\DemosPlanCoreBundle\Logic\File;

use League\Flysystem\Config;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;
use Throwable;

/**
 * Writes many local files to the default storage. On S3 the uploads run
 * concurrently, opening each local file only while it is uploaded; any other
 * storage gets the files one after another.
 */
class ConcurrentFileWriter
{
    public const S3_SOURCE = 's3.storage';

    private const FDS_PER_UPLOAD = 2;
    private const FD_RESERVE = 64;

    public function __construct(
        private readonly FilesystemOperator $defaultStorage,
        private readonly ConfigurableAclS3Adapter $s3Adapter,
        private readonly string $filesSource,
        private readonly int $concurrency = 16,
    ) {
    }

    /**
     * @param array<string, string> $files storage path => local file path
     *
     * @return array<string, Throwable> failed writes by storage path; the others succeeded
     */
    public function writeFiles(array $files): array
    {
        if (self::S3_SOURCE === $this->filesSource) {
            return $this->writeToS3($files);
        }

        $failures = [];
        foreach ($files as $path => $localFile) {
            try {
                $stream = $this->open($localFile);
                try {
                    $this->defaultStorage->writeStream($path, $stream);
                } finally {
                    fclose($stream);
                }
            } catch (Throwable $e) {
                $failures[$path] = $e;
            }
        }

        return $failures;
    }

    /**
     * @param array<string, string> $files
     *
     * @return array<string, Throwable>
     */
    private function writeToS3(array $files): array
    {
        $openers = array_map(fn (string $localFile) => fn () => $this->open($localFile), $files);

        try {
            return $this->s3Adapter->writeStreams($openers, new Config(), $this->concurrency());
        } catch (Throwable $e) {
            $failures = [];
            foreach (array_keys($files) as $path) {
                $failures[$path] = UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
            }

            return $failures;
        }
    }

    /**
     * Every upload holds a local file and a socket, so the concurrency is capped
     * by the file descriptors the process has left.
     */
    private function concurrency(): int
    {
        $limit = function_exists('posix_getrlimit') ? (posix_getrlimit()['soft openfiles'] ?? null) : null;
        $open = @scandir('/proc/self/fd');

        return self::concurrencyWithinFdBudget(
            $this->concurrency,
            is_numeric($limit) ? (int) $limit : null,
            false === $open ? null : count($open) - 2,
        );
    }

    public static function concurrencyWithinFdBudget(int $wanted, ?int $fdLimit, ?int $fdsOpen): int
    {
        if (null === $fdLimit || null === $fdsOpen) {
            return max(1, $wanted);
        }

        $spare = intdiv($fdLimit - $fdsOpen - self::FD_RESERVE, self::FDS_PER_UPLOAD);

        return max(1, min($wanted, $spare));
    }

    /**
     * @return resource
     */
    private function open(string $localFile)
    {
        $stream = @fopen($localFile, 'rb');
        if (false === $stream) {
            throw UnableToReadFile::fromLocation($localFile, 'cannot open local file');
        }

        return $stream;
    }
}
