<?php

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\Core\Unit\File\Unit;

use Aws\CommandInterface;
use Aws\Result;
use Aws\S3\S3Client;
use demosplan\DemosPlanCoreBundle\Logic\File\ConcurrentFileWriter;
use demosplan\DemosPlanCoreBundle\Logic\File\ConfigurableAclS3Adapter;
use GuzzleHttp\Promise\Create;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class ConcurrentFileWriterTest extends TestCase
{
    /** @var array<string, string> object key => uploaded body */
    private array $uploaded = [];

    /** @var list<string> */
    private array $localFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->localFiles as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function testWritesToS3WhenS3IsTheFilesSource(): void
    {
        $storage = new Filesystem(new InMemoryFilesystemAdapter());
        $writer = new ConcurrentFileWriter($storage, $this->s3Adapter(), ConcurrentFileWriter::S3_SOURCE, 2);

        $failures = $writer->writeFiles([
            '2026/12/a' => $this->localFile('A'),
            '2026/12/b' => $this->localFile('B'),
            '2026/12/c' => $this->localFile('C'),
        ]);

        self::assertSame([], $failures);
        ksort($this->uploaded);
        self::assertSame(['2026/12/a' => 'A', '2026/12/b' => 'B', '2026/12/c' => 'C'], $this->uploaded);
        self::assertFalse($storage->fileExists('2026/12/a'));
    }

    public function testWritesToTheDefaultStorageForOtherFilesSources(): void
    {
        $storage = new Filesystem(new InMemoryFilesystemAdapter());
        $writer = new ConcurrentFileWriter($storage, $this->s3Adapter(), 'local.storage');

        $failures = $writer->writeFiles([
            '2026/12/a' => $this->localFile('A'),
            '2026/12/b' => $this->localFile('B'),
        ]);

        self::assertSame([], $failures);
        self::assertSame('A', $storage->read('2026/12/a'));
        self::assertSame('B', $storage->read('2026/12/b'));
        self::assertSame([], $this->uploaded);
    }

    public function testMissingLocalFileIsReportedAndTheOthersAreWritten(): void
    {
        foreach ([ConcurrentFileWriter::S3_SOURCE, 'local.storage'] as $source) {
            $this->uploaded = [];
            $storage = new Filesystem(new InMemoryFilesystemAdapter());
            $writer = new ConcurrentFileWriter($storage, $this->s3Adapter(), $source);

            $failures = $writer->writeFiles([
                '2026/12/missing' => sys_get_temp_dir().'/does-not-exist-'.uniqid('', true),
                '2026/12/a'       => $this->localFile('A'),
            ]);

            self::assertSame(['2026/12/missing'], array_keys($failures), $source);
            $written = ConcurrentFileWriter::S3_SOURCE === $source
                ? array_keys($this->uploaded)
                : ($storage->fileExists('2026/12/a') ? ['2026/12/a'] : []);
            self::assertSame(['2026/12/a'], $written, $source);
        }
    }

    public function testConcurrencyIsCappedByTheSpareFileDescriptors(): void
    {
        self::assertSame(16, ConcurrentFileWriter::concurrencyWithinFdBudget(16, null, null));
        self::assertSame(16, ConcurrentFileWriter::concurrencyWithinFdBudget(16, 1024, 100));
        self::assertSame(8, ConcurrentFileWriter::concurrencyWithinFdBudget(16, 1024, 944));
        self::assertSame(1, ConcurrentFileWriter::concurrencyWithinFdBudget(16, 1024, 1024));
    }

    private function s3Adapter(): ConfigurableAclS3Adapter
    {
        $client = new S3Client([
            'region'      => 'eu-central-2',
            'version'     => 'latest',
            'credentials' => ['key' => 'key', 'secret' => 'secret'],
            'handler'     => function (CommandInterface $command, RequestInterface $request) {
                if ('PutObject' === $command->getName()) {
                    $this->uploaded[$command['Key']] = (string) $request->getBody();
                }

                return Create::promiseFor(new Result([]));
            },
        ]);

        return new ConfigurableAclS3Adapter($client, 'test-bucket', '', null, null, [], true, true);
    }

    private function localFile(string $contents): string
    {
        $file = tempnam(sys_get_temp_dir(), 'concurrent-writer-');
        file_put_contents($file, $contents);
        $this->localFiles[] = $file;

        return $file;
    }
}
