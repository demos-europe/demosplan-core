<?php

declare(strict_types=1);

/**
 * This file is part of the package demosplan.
 *
 * (c) 2010-present DEMOS plan GmbH, for more information see the license file.
 *
 * All rights reserved
 */

namespace Tests\Core\File\Functional;

use demosplan\DemosPlanCoreBundle\DataFixtures\ORM\TestData\LoadUserData;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;
use Tests\Base\FunctionalTestCase;
use TusPhp\Tus\Server;

/**
 * The tus server reads the request from PHP globals, so requests sent through the test client
 * only exercise the Symfony security layer in front of it.
 */
class TusUploadAccessTest extends FunctionalTestCase
{
    private const UPLOAD_URL = '/_tus/upload';
    private const ACCESS_DENIED_STATUS_CODES = [
        Response::HTTP_FOUND,
        Response::HTTP_UNAUTHORIZED,
        Response::HTTP_FORBIDDEN,
    ];

    private ?KernelBrowser $client = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = $this->makeClient();
    }

    public function testUploadRequiresLogin(): void
    {
        $this->createUpload();

        self::assertContains($this->client->getResponse()->getStatusCode(), self::ACCESS_DENIED_STATUS_CODES);
    }

    public function testLoggedInUserReachesUploadServer(): void
    {
        $this->client->loginUser($this->getUserReference(LoadUserData::TEST_USER_FP_ONLY), 'main');

        $this->createUpload();

        self::assertNotContains($this->client->getResponse()->getStatusCode(), self::ACCESS_DENIED_STATUS_CODES);
    }

    public function testServerUsesConfiguredMaximumUploadSize(): void
    {
        $server = $this->getContainer()->get(Server::class);

        self::assertSame(
            (int) $this->getContainer()->getParameter('tus_max_upload_size'),
            $server->getMaxUploadSize()
        );
    }

    private function createUpload(): void
    {
        $this->client->request('POST', self::UPLOAD_URL, [], [], [
            'HTTP_TUS_RESUMABLE'   => '1.0.0',
            'HTTP_UPLOAD_LENGTH'   => '10',
            'HTTP_UPLOAD_METADATA' => 'filename '.base64_encode('test.txt'),
        ]);
    }
}
