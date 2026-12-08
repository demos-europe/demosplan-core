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
use Aws\Exception\AwsException;
use Aws\Result;
use Aws\S3\S3Client;
use demosplan\DemosPlanCoreBundle\Logic\File\ConfigurableAclS3Adapter;
use GuzzleHttp\Promise\Create;
use League\Flysystem\Config;
use League\Flysystem\UnableToWriteFile;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * Verifies the configurable ACL behaviour of {@link ConfigurableAclS3Adapter}.
 *
 * The adapter is driven against a real {@link S3Client} whose handler is replaced
 * with a closure that records each issued command together with the resulting
 * request, instead of performing network I/O. The contract that matters to
 * BucketOwnerEnforced buckets (e.g. IONOS) is the absence of the x-amz-acl
 * header on the wire, so the assertions inspect the captured request headers.
 */
class ConfigurableAclS3AdapterTest extends TestCase
{
    private const BUCKET = 'test-bucket';

    /** @var array<int, array{name: string, aclHeader: string, key: ?string}> */
    private array $captured = [];

    /** @var list<string> object keys whose upload fails */
    private array $failingKeys = [];

    private function createAdapter(bool $disableAcl): ConfigurableAclS3Adapter
    {
        $this->captured = [];

        $client = new S3Client([
            'region'      => 'eu-central-2',
            'version'     => 'latest',
            'credentials' => ['key' => 'key', 'secret' => 'secret'],
            'handler'     => function (CommandInterface $command, RequestInterface $request) {
                $this->captured[] = [
                    'name'      => $command->getName(),
                    'aclHeader' => $request->getHeaderLine('x-amz-acl'),
                    'key'       => $command['Key'] ?? null,
                ];

                if (in_array($command['Key'] ?? null, $this->failingKeys, true)) {
                    return Create::rejectionFor(new AwsException('upload failed', $command));
                }

                return Create::promiseFor(new Result([]));
            },
        ]);

        return new ConfigurableAclS3Adapter(
            $client,
            self::BUCKET,
            '',
            null,
            null,
            [],
            true,
            $disableAcl,
        );
    }

    /**
     * @return array<int, array{name: string, aclHeader: string}>
     */
    private function commandsNamed(string $name): array
    {
        return array_values(array_filter(
            $this->captured,
            static fn (array $command): bool => $command['name'] === $name,
        ));
    }

    public function testWriteOmitsAclHeaderWhenDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);

        $adapter->write('2024/11/some-hash', 'contents', new Config());

        $putObjects = $this->commandsNamed('PutObject');
        self::assertCount(1, $putObjects);
        self::assertSame('', $putObjects[0]['aclHeader']);
    }

    public function testWriteStreamOmitsAclHeaderWhenDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, 'contents');
        rewind($stream);

        $adapter->writeStream('2024/11/some-hash', $stream, new Config());

        $putObjects = $this->commandsNamed('PutObject');
        self::assertCount(1, $putObjects);
        self::assertSame('', $putObjects[0]['aclHeader']);
    }

    public function testWriteSendsAclHeaderWhenNotDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: false);

        $adapter->write('2024/11/some-hash', 'contents', new Config());

        $putObjects = $this->commandsNamed('PutObject');
        self::assertCount(1, $putObjects);
        self::assertSame('private', $putObjects[0]['aclHeader']);
    }

    public function testCopyOmitsAclHeaderWhenDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);

        $adapter->copy('source/key', 'destination/key', new Config());

        $copyObjects = $this->commandsNamed('CopyObject');
        self::assertCount(1, $copyObjects);
        self::assertSame('', $copyObjects[0]['aclHeader']);
    }

    public function testCopySendsAclHeaderWhenNotDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: false);

        $adapter->copy('source/key', 'destination/key', new Config());

        $copyObjects = $this->commandsNamed('CopyObject');
        self::assertCount(1, $copyObjects);
        self::assertSame('private', $copyObjects[0]['aclHeader']);
    }

    public function testSetVisibilityIsNoOpWhenDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);

        $adapter->setVisibility('2024/11/some-hash', 'private');

        self::assertSame([], $this->commandsNamed('PutObjectAcl'));
    }

    public function testWriteStreamsUploadsAllStreamsWithoutAclWhenDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);

        $failures = $adapter->writeStreams($this->streams(['2024/11/a', '2024/11/b', '2024/11/c']), new Config(), 2);

        self::assertSame([], $failures);
        $putObjects = $this->commandsNamed('PutObject');
        self::assertSame(['2024/11/a', '2024/11/b', '2024/11/c'], $this->sortedKeys($putObjects));
        self::assertSame(['', '', ''], array_column($putObjects, 'aclHeader'));
    }

    public function testWriteStreamsSendsAclHeaderWhenNotDisabled(): void
    {
        $adapter = $this->createAdapter(disableAcl: false);

        $adapter->writeStreams($this->streams(['2024/11/a', '2024/11/b']), new Config(), 4);

        self::assertSame(['private', 'private'], array_column($this->commandsNamed('PutObject'), 'aclHeader'));
    }

    public function testWriteStreamsReportsFailedUploadsAndUploadsTheRest(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);
        $this->failingKeys = ['2024/11/b'];

        $failures = $adapter->writeStreams($this->streams(['2024/11/a', '2024/11/b', '2024/11/c']), new Config(), 2);

        self::assertSame(['2024/11/b'], array_keys($failures));
        self::assertInstanceOf(UnableToWriteFile::class, $failures['2024/11/b']);
        self::assertSame(['2024/11/a', '2024/11/b', '2024/11/c'], $this->sortedKeys($this->commandsNamed('PutObject')));
    }

    public function testWriteStreamsKeepsAtMostConcurrencyStreamsOpen(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);
        $opened = [];
        $maxOpen = 0;
        $openers = [];
        foreach (range(1, 10) as $i) {
            $openers['2024/11/'.$i] = static function () use (&$opened, &$maxOpen, $i) {
                $stream = fopen('php://temp', 'r+b');
                fwrite($stream, 'contents '.$i);
                rewind($stream);
                $opened[] = $stream;
                $maxOpen = max($maxOpen, count(array_filter($opened, is_resource(...))));

                return $stream;
            };
        }

        $failures = $adapter->writeStreams($openers, new Config(), 3);

        self::assertSame([], $failures);
        self::assertCount(10, $this->commandsNamed('PutObject'));
        self::assertLessThanOrEqual(3, $maxOpen);
        self::assertSame([], array_filter($opened, is_resource(...)));
    }

    public function testWriteStreamsReportsStreamsThatCannotBeOpenedAndUploadsTheRest(): void
    {
        $adapter = $this->createAdapter(disableAcl: true);
        $openers = $this->streams(['2024/11/a', '2024/11/c']);
        $openers['2024/11/b'] = static fn () => throw new RuntimeException('cannot open');

        $failures = $adapter->writeStreams($openers, new Config(), 2);

        self::assertSame(['2024/11/b'], array_keys($failures));
        self::assertSame(['2024/11/a', '2024/11/c'], $this->sortedKeys($this->commandsNamed('PutObject')));
    }

    /**
     * @param list<string> $paths
     *
     * @return array<string, callable(): resource>
     */
    private function streams(array $paths): array
    {
        $openers = [];
        foreach ($paths as $path) {
            $openers[$path] = static function () use ($path) {
                $stream = fopen('php://temp', 'r+b');
                fwrite($stream, 'contents of '.$path);
                rewind($stream);

                return $stream;
            };
        }

        return $openers;
    }

    /**
     * @param array<int, array{key: ?string}> $commands
     *
     * @return list<?string>
     */
    private function sortedKeys(array $commands): array
    {
        $keys = array_column($commands, 'key');
        sort($keys);

        return $keys;
    }
}
